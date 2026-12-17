<?php

namespace App\Reports\Services;

use RuntimeException;
use ZipArchive;

/** Applies measured typography to the approved ICAT email and school fields. */
final class IcatEmailTypography
{
    private const SCHOOL_TARGETS = [
        'shs_school_name' => ['icat_shs_school_name', 242.54, false, 165.65, 294.92, 9.0, 180],
        'shs_school_address' => ['icat_shs_school_address', 199.34, false, 208.85, 306.6, 9.0, 180],
        'prior_school_name' => ['icat_prior_school_name', 184.94, false, 223.25, 328.04, 9.0, 180],
        'prior_school_address' => ['icat_prior_school_address', 184.94, false, 223.25, 339.72, 9.0, 180],
    ];

    private const SCHOOL_FONT_SIZES = [8.0, 7.5, 7.0, 6.5, 6.0];

    /**
     * @param array{
     *     contact_email_top:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     contact_email:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     shs_school_name?:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     shs_school_address?:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     prior_school_name?:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     prior_school_address?:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     identity:string
     * } $typography
     * @param  array<string,string>  $fields
     */
    public function applyToFilledDocument(string $docxPath, array $fields, array $typography): void
    {
        $targets = [
            'contact_email_top' => ['icat_contact_email_top', 112.58, true, 396.07, 188.05, 8.5, 170],
            'contact_email' => ['icat_contact_email', 184.58, false, 324.07, 262.84, 8.5, 170],
        ];
        foreach (self::SCHOOL_TARGETS as $field => $target) {
            if (($fields[$field] ?? '') !== '') {
                $targets[$field] = $target;
            }
        }

        if (! is_string($typography['identity'] ?? null)
            || preg_match('/\A[a-f0-9]{64}\z/', $typography['identity']) !== 1) {
            throw new RuntimeException('icat_email_typography_identity_invalid');
        }

        $zip = new ZipArchive;
        if ($zip->open($docxPath) !== true) {
            throw new RuntimeException('icat_email_typography_document_unavailable');
        }
        $closeAttempted = false;
        try {
            $xml = $zip->getFromName('word/document.xml');
            if (! is_string($xml)) {
                throw new RuntimeException('icat_email_typography_document_invalid');
            }

            foreach ($targets as $field => [$shapeName, $width, $mayWrap, $x, $y, $sourceHeightPt, $lineSpacing]) {
                $plan = $typography[$field] ?? null;
                $isSchoolField = array_key_exists($field, self::SCHOOL_TARGETS);
                $allowedSizes = $isSchoolField ? self::SCHOOL_FONT_SIZES : [7.0, 7.5];
                $expectedPlanHeight = $isSchoolField
                    ? 9.0
                    : (($plan['line_count'] ?? 0) === 2 ? 18.0 : 8.5);
                if (! is_array($plan)
                    || ($plan['shape_name'] ?? null) !== $shapeName
                    || ($plan['width_pt'] ?? null) !== $width
                    || ! in_array($plan['font_pt'] ?? null, $allowedSizes, true)
                    || ! in_array($plan['line_count'] ?? null, $mayWrap ? [1, 2] : [1], true)
                    || ($plan['height_pt'] ?? null) !== $expectedPlanHeight
                    || (($plan['line_count'] ?? 0) === 2 && (! $mayWrap || ($plan['font_pt'] ?? null) !== 7.0 || ! is_int($plan['break_after_bytes'] ?? null)))
                    || (($plan['line_count'] ?? 0) === 1 && ($plan['break_after_bytes'] ?? null) !== null)) {
                    throw new RuntimeException('icat_email_typography_plan_invalid');
                }

                preg_match_all('/<wp:anchor\b[^>]*>.*?<\/wp:anchor>/s', $xml, $anchors, PREG_OFFSET_CAPTURE);
                $found = [];
                foreach ($anchors[0] as [$anchor, $offset]) {
                    if (preg_match('/<wp:docPr\b[^>]*\bname="'.preg_quote($shapeName, '/').'"/s', $anchor) === 1) {
                        $found[] = [$anchor, $offset];
                    }
                }
                if (count($found) !== 1) {
                    throw new RuntimeException('icat_email_typography_shape_missing_or_duplicated');
                }

                [$anchor, $offset] = $found[0];
                $this->assertAnchorPosition($anchor, $x, $y);
                $expectedWidth = (int) round($width * 12700);
                $expectedHeight = (int) round($sourceHeightPt * 12700);
                $targetHeight = (int) round(((float) $plan['height_pt']) * 12700);
                $anchor = $this->assertAndResizeExtent($anchor, 'wp:extent', $expectedWidth, $expectedHeight, $targetHeight, $lineSpacing);
                $anchor = $this->assertAndResizeExtent($anchor, 'a:ext', $expectedWidth, $expectedHeight, $targetHeight, $lineSpacing);
                $value = $fields[$field] ?? '';
                if ($value !== '') {
                    $anchor = $this->resizeRun($anchor, $value, $plan);
                } elseif ($this->textFromAnchor($anchor) !== '') {
                    throw new RuntimeException('icat_email_typography_text_mismatch');
                }
                $xml = substr_replace($xml, $anchor, $offset, strlen($found[0][0]));
            }

            if (! $zip->addFromString('word/document.xml', $xml)) {
                throw new RuntimeException('icat_email_typography_document_write_failed');
            }
            $closeAttempted = true;
            if (! $zip->close()) {
                throw new RuntimeException('icat_email_typography_document_close_failed');
            }
        } finally {
            if (! $closeAttempted) {
                $zip->close();
            }
        }
    }

    private function assertAnchorPosition(string $anchor, float $x, float $y): void
    {
        $expectedX = (string) (int) round($x * 12700);
        $expectedY = (string) (int) round($y * 12700);
        if (preg_match('/<wp:positionH\\b[^>]*>\\s*<wp:posOffset>'.$expectedX.'<\\/wp:posOffset>\\s*<\\/wp:positionH>/s', $anchor) !== 1
            || preg_match('/<wp:positionV\\b[^>]*>\\s*<wp:posOffset>'.$expectedY.'<\\/wp:posOffset>\\s*<\\/wp:positionV>/s', $anchor) !== 1) {
            throw new RuntimeException('icat_email_typography_shape_geometry_mismatch');
        }
    }

    private function assertAndResizeExtent(string $xml, string $element, int $width, int $sourceHeight, int $targetHeight, int $lineSpacing): string
    {
        preg_match_all('/<'.preg_quote($element, '/').'\\b([^>]*)\\/>/s', $xml, $matches, PREG_OFFSET_CAPTURE);
        if (count($matches[0]) !== 1
            || preg_match('/\\bcx=\"'.$width.'\"/', $matches[1][0][0]) !== 1
            || preg_match('/\\bcy=\"'.$sourceHeight.'\"/', $matches[1][0][0]) !== 1) {
            throw new RuntimeException('icat_email_typography_shape_geometry_mismatch');
        }
        if ($sourceHeight !== $targetHeight) {
            $attributes = preg_replace('/\\bcy=\"'.$sourceHeight.'\"/', 'cy="'.$targetHeight.'"', $matches[1][0][0], 1, $count);
            if (! is_string($attributes) || $count !== 1) {
                throw new RuntimeException('icat_email_typography_shape_geometry_mismatch');
            }
            $xml = substr_replace($xml, '<'.$element.$attributes.'/>', $matches[0][0][1], strlen($matches[0][0][0]));
        }
        preg_match_all('/<w:spacing\\b([^>]*)\\/>/s', $xml, $spacing);
        if (count($spacing[0]) !== 1
            || preg_match('/\\bw:line="'.$lineSpacing.'"/', $spacing[1][0]) !== 1
            || preg_match('/\\bw:lineRule="exact"/', $spacing[1][0]) !== 1) {
            throw new RuntimeException('icat_email_typography_shape_geometry_mismatch');
        }

        return $xml;
    }

    /** @param array<string,mixed> $plan */
    private function resizeRun(string $anchor, string $value, array $plan): string
    {
        $break = $plan['break_after_bytes'] ?? null;
        $first = $break === null ? null : substr($value, 0, $break);
        $second = $break === null ? null : substr($value, $break);
        if ($break !== null && ($break <= 0 || $break >= strlen($value) || ! $this->isGraphemeBoundary($value, $break) || $first.$second !== $value)) {
            throw new RuntimeException('icat_email_typography_plan_invalid');
        }

        $matched = 0;
        $halfPoints = (string) (int) round(((float) $plan['font_pt']) * 2);
        $resized = preg_replace_callback('/<w:r\b[^>]*>.*?<\/w:r>/s', function (array $match) use ($value, $first, $second, $halfPoints, &$matched): string {
            if ($this->textFromAnchor($match[0]) !== $value) {
                return $match[0];
            }
            $matched++;
            preg_match_all('/<w:t\b[^>]*>.*?<\/w:t>/s', $match[0], $texts, PREG_OFFSET_CAPTURE);
            if (count($texts[0]) !== 1) {
                throw new RuntimeException('icat_email_typography_run_missing_or_duplicated');
            }
            $run = $match[0];
            if ($first !== null && $second !== null) {
                preg_match('/^<w:t\b([^>]*)>/s', $texts[0][0][0], $opening);
                $attrs = preg_replace('/\s+xml:space="[^"]*"/', '', $opening[1] ?? '');
                $replacement = '<w:t'.$attrs.' xml:space="preserve">'.htmlspecialchars($first, ENT_QUOTES | ENT_XML1, 'UTF-8').'</w:t><w:br w:type="textWrapping"/><w:t'.$attrs.' xml:space="preserve">'.htmlspecialchars($second, ENT_QUOTES | ENT_XML1, 'UTF-8').'</w:t>';
                $run = substr_replace($run, $replacement, $texts[0][0][1], strlen($texts[0][0][0]));
            }
            if (preg_match('/<w:rPr\b[^>]*>.*?<\/w:rPr>/s', $run) === 1) {
                $run = preg_replace_callback('/<w:rPr\b[^>]*>.*?<\/w:rPr>/s', static function (array $properties) use ($halfPoints): string {
                    $updated = preg_replace('/<w:sz\b[^>]*\/>/', '<w:sz w:val="'.$halfPoints.'"/>', $properties[0], 1, $count);
                    if ($count === 0) {
                        $updated = preg_replace('/<\/w:rPr>/', '<w:sz w:val="'.$halfPoints.'"/></w:rPr>', $updated, 1);
                    }
                    $updated = preg_replace('/<w:szCs\b[^>]*\/>/', '<w:szCs w:val="'.$halfPoints.'"/>', $updated, 1, $countCs);
                    if ($countCs === 0) {
                        $updated = preg_replace('/<\/w:rPr>/', '<w:szCs w:val="'.$halfPoints.'"/></w:rPr>', $updated, 1);
                    }

                    return $updated;
                }, $run, 1) ?? $run;
            } else {
                $run = preg_replace('/(<w:r\b[^>]*>)/', '$1<w:rPr><w:sz w:val="'.$halfPoints.'"/><w:szCs w:val="'.$halfPoints.'"/></w:rPr>', $run, 1) ?? $run;
            }

            return $run;
        }, $anchor);
        if ($matched !== 1 || ! is_string($resized) || $this->textFromAnchor($resized) !== $value) {
            throw new RuntimeException('icat_email_typography_run_missing_or_duplicated');
        }

        return $resized;
    }

    private function isGraphemeBoundary(string $text, int $offset): bool
    {
        preg_match_all('/\\X/u', $text, $matches);
        $position = 0;
        foreach ($matches[0] as $grapheme) {
            $position += strlen($grapheme);
            if ($position === $offset) {
                return true;
            }
            if ($position > $offset) {
                return false;
            }
        }

        return false;
    }

    private function textFromAnchor(string $anchor): string
    {
        preg_match_all('/<w:t\b[^>]*>(.*?)<\/w:t>/s', $anchor, $matches);

        return implode('', array_map(static fn (string $text): string => html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8'), $matches[1]));
    }
}

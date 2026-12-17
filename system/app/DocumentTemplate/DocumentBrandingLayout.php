<?php

namespace App\DocumentTemplate;

/** Shared geometry contract for versioned flow documents with repeating branding. */
final class DocumentBrandingLayout
{
    public const VERSION = 1;

    public const GAP_MM = 4.0;

    public const MIN_BODY_MM = 20.0;

    private const REGIONS = ['header', 'footer', 'left_sidebar', 'right_sidebar'];

    /** @param array<string, mixed> $document @return list<array{code: string, message: string, component_id?: string}> */
    public function diagnostics(array $document): array
    {
        if (! array_key_exists('branding_layout_version', $document)) {
            $errors = [];
            foreach (is_array($document['components'] ?? null) ? $document['components'] : [] as $index => $component) {
                if (! is_array($component)) {
                    continue;
                }
                $placement = $component['placement'] ?? 'body';
                $group = $component['branding_group'] ?? null;
                if ($placement !== 'body' || (array_key_exists('branding_group', $component) && $group !== null)) {
                    $id = is_string($component['id'] ?? null) ? $component['id'] : 'component-'.($index + 1);
                    $errors[] = ['code' => 'branding_version_required', 'message' => "Component [{$id}] needs branding layout version 1 before using a non-body placement or branding group.", 'component_id' => $id];
                }
            }

            return $errors;
        }
        if (! is_int($document['branding_layout_version']) || $document['branding_layout_version'] !== self::VERSION) {
            return [['code' => 'branding_version', 'message' => 'Unsupported branding layout version.']];
        }

        $errors = [];
        if (($document['layout_paradigm'] ?? null) !== 'flow') {
            $errors[] = ['code' => 'branding_layout_paradigm', 'message' => 'Repeating branding requires flow layout. Convert this document to flow explicitly before using branding.'];
        }
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $groups = [];
        $layout = $this->calculate($document, false);
        foreach ($components as $index => $component) {
            if (! is_array($component)) {
                continue;
            }
            $id = is_string($component['id'] ?? null) ? $component['id'] : 'component-'.($index + 1);
            $placement = $component['placement'] ?? 'body';
            if (! is_string($placement) || ! in_array($placement, ['body', ...self::REGIONS], true)) {
                $errors[] = ['code' => 'branding_placement', 'message' => "Component [{$id}] has an unsupported placement.", 'component_id' => $id];

                continue;
            }
            $type = is_string($component['type'] ?? null) ? $component['type'] : '';
            foreach (['w', 'h'] as $dimension) {
                $value = $component[$dimension] ?? null;
                if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value <= 0) {
                    $errors[] = ['code' => 'branding_geometry', 'message' => "Component [{$id}] must have a finite positive {$dimension} dimension in millimetres.", 'component_id' => $id];
                }
            }
            if ($type === 'image') {
                $props = is_array($component['props'] ?? null) ? $component['props'] : [];
                $assetId = $props['asset_id'] ?? null;
                $src = $props['src'] ?? null;
                if (! is_string($assetId) || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $assetId) !== 1
                    || ! is_string($src) || preg_match('/^data:image\\/(?:png|jpeg);base64,[A-Za-z0-9+\\/=]+$/i', $src) !== 1) {
                    $errors[] = ['code' => 'branding_image_asset', 'message' => "Image component [{$id}] must reference an authorized private image asset with a canonical PNG or JPEG data URI.", 'component_id' => $id];
                }
                if (! is_numeric($props['intrinsic_width'] ?? null) || ! is_finite((float) $props['intrinsic_width']) || (float) $props['intrinsic_width'] <= 0
                    || ! is_numeric($props['intrinsic_height'] ?? null) || ! is_finite((float) $props['intrinsic_height']) || (float) $props['intrinsic_height'] <= 0) {
                    $errors[] = ['code' => 'branding_image_dimensions', 'message' => "Image component [{$id}] needs verified positive intrinsic dimensions.", 'component_id' => $id];
                }
            }
            if (in_array($placement, self::REGIONS, true)) {
                if (! in_array($type, ['text', 'paragraph', 'image', 'header', 'footer'], true)) {
                    $errors[] = ['code' => 'branding_type', 'message' => "Component [{$id}] cannot be placed in repeating branding; only static text, paragraph, image, header, and footer components are supported.", 'component_id' => $id];
                } else {
                    $props = is_array($component['props'] ?? null) ? $component['props'] : [];
                    $templates = is_array($document['component_templates'] ?? null) ? $document['component_templates'] : [];
                    $template = is_array($templates[$type] ?? null) ? ($templates[$type]['html'] ?? '') : '';
                    $hasDynamicTemplate = is_string($template) && preg_match('/\\{\\{\\s*(?!slot:)[a-zA-Z0-9_.]+\\s*\\}\\}/', $template) === 1;
                    if ($this->containsDynamicContent($props) || $hasDynamicTemplate) {
                        $errors[] = ['code' => 'branding_dynamic_content', 'message' => "Branding component [{$id}] must contain static text or an authorized image only; live fields and macros are not allowed.", 'component_id' => $id];
                    }
                }
            }
            if ($placement === 'body' && $type === 'image') {
                $width = $this->finite($component['w'] ?? NAN);
                $height = $this->finite($component['h'] ?? NAN);
                if ($width > 0 && $height > 0 && ($width > $layout['body']['width_mm'] || $height > $layout['body']['height_mm'])) {
                    $errors[] = ['code' => 'branding_body_image_overflow', 'message' => "Body image [{$id}] is too large to fit on a fresh page; resize it before saving.", 'component_id' => $id];
                }
            }
            if ($placement === 'body' && $type === 'spacer') {
                $height = $this->finite($component['h'] ?? NAN);
                if ($height > 0 && $height > $layout['body']['height_mm']) {
                    $errors[] = ['code' => 'branding_body_spacer_overflow', 'message' => "Body spacer [{$id}] is too tall to fit on a fresh page; reduce its height before saving.", 'component_id' => $id];
                }
            }
            if (array_key_exists('branding_group', $component) && $component['branding_group'] !== null) {
                $group = $component['branding_group'];
                if (! is_string($group) || trim($group) === '') {
                    $errors[] = ['code' => 'branding_group', 'message' => "Component [{$id}] has an invalid group identifier.", 'component_id' => $id];
                } elseif (! in_array($type, ['text', 'paragraph', 'image'], true)) {
                    $errors[] = ['code' => 'branding_group', 'message' => "Component [{$id}] cannot belong to a static branding group.", 'component_id' => $id];
                } else {
                    $props = is_array($component['props'] ?? null) ? $component['props'] : [];
                    if ($this->containsDynamicContent($props)) {
                        $errors[] = ['code' => 'branding_dynamic_content', 'message' => "Branding group component [{$id}] must contain static content only.", 'component_id' => $id];
                    }
                    $groups[$group][] = ['id' => $id, 'region' => $placement];
                }
            }
        }
        foreach ($groups as $members) {
            if (count(array_unique(array_column($members, 'region'))) > 1) {
                $ids = implode(', ', array_column($members, 'id'));
                $errors[] = ['code' => 'branding_group_region', 'message' => "Branding group components [{$ids}] must use the same region."];
            }
        }

        return [...$errors, ...$layout['diagnostics']];
    }

    /** @param array<string, mixed> $document @return array<string, mixed> */
    public function calculate(array $document, bool $includeDiagnostics = true): array
    {
        $page = is_array($document['page'] ?? null) ? $document['page'] : [];
        $pageWidth = $this->finite($page['width_mm'] ?? 210);
        $pageHeight = $this->finite($page['height_mm'] ?? 297);
        $margin = $this->finite($page['margin_mm'] ?? 12);
        $contentWidth = $pageWidth - 2 * $margin;
        $contentHeight = $pageHeight - 2 * $margin;
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $regions = array_fill_keys(self::REGIONS, []);
        foreach ($components as $index => $component) {
            if (is_array($component) && is_string($component['placement'] ?? 'body') && isset($regions[$component['placement'] ?? 'body'])) {
                $regions[$component['placement'] ?? 'body'][] = ['component' => $component, 'index' => $index];
            }
        }

        $sizes = [];
        foreach ($regions as $region => $items) {
            $width = 0.0;
            $height = 0.0;
            foreach ($items as $item) {
                $width = max($width, $this->finite($item['component']['w'] ?? NAN));
                $height += $this->finite($item['component']['h'] ?? NAN);
            }
            if (count($items) > 1) {
                $height += self::GAP_MM * (count($items) - 1);
            }
            $sizes[$region] = ['width_mm' => $width, 'height_mm' => $height];
        }

        $header = $sizes['header']['height_mm'];
        $footer = $sizes['footer']['height_mm'];
        $headerGap = $header > 0 ? self::GAP_MM : 0.0;
        $footerGap = $footer > 0 ? self::GAP_MM : 0.0;
        $left = $sizes['left_sidebar']['width_mm'];
        $right = $sizes['right_sidebar']['width_mm'];
        $leftGap = $left > 0 ? self::GAP_MM : 0.0;
        $rightGap = $right > 0 ? self::GAP_MM : 0.0;
        $bodyWidth = $contentWidth - $left - $leftGap - $right - $rightGap;
        $bodyHeight = $contentHeight - $header - $headerGap - $footer - $footerGap;
        $diagnostics = [];
        if (! is_finite($pageWidth) || ! is_finite($pageHeight) || ! is_finite($margin) || ! is_finite($contentWidth) || ! is_finite($contentHeight) || $margin < 0 || $contentWidth <= 0 || $contentHeight <= 0) {
            $diagnostics[] = ['code' => 'branding_page_geometry', 'message' => 'Page dimensions and margins must be finite and leave a positive printable area.'];
        }
        if (! is_finite($bodyWidth) || ! is_finite($bodyHeight) || $bodyWidth < self::MIN_BODY_MM || $bodyHeight < self::MIN_BODY_MM) {
            $diagnostics[] = ['code' => 'branding_body_overflow', 'message' => 'Branding regions leave less than 20mm of usable body width or height. Reduce the branding dimensions or page margins.'];
        }

        $placements = [];
        foreach ($regions as $region => $items) {
            $cursor = match ($region) {
                'header' => $margin,
                'footer' => $pageHeight - $margin - $sizes[$region]['height_mm'],
                default => $margin + $header + $headerGap,
            };
            foreach ($items as $item) {
                $component = $item['component'];
                $width = $this->finite($component['w'] ?? NAN);
                $height = $this->finite($component['h'] ?? NAN);
                $x = match ($region) {
                    'left_sidebar' => $margin,
                    'right_sidebar' => $pageWidth - $margin - $right,
                    default => $margin + ($contentWidth - $width) / 2,
                };
                $y = $cursor;
                $placements[$item['index']] = ['id' => (string) ($component['id'] ?? 'component-'.($item['index'] + 1)), 'x_mm' => $x, 'y_mm' => $y, 'width_mm' => $width, 'height_mm' => $height];
                $cursor += $height + self::GAP_MM;
                if (($region === 'header' || $region === 'footer') && $width > $contentWidth) {
                    $diagnostics[] = ['code' => 'branding_region_overflow', 'message' => "Branding component [{$placements[$item['index']]['id']}] is wider than the printable page area.", 'component_id' => $placements[$item['index']]['id']];
                }
                if (($region === 'left_sidebar' || $region === 'right_sidebar')
                    && $y + $height > ($margin + $header + $headerGap + $bodyHeight) + 0.01) {
                    $label = $region === 'left_sidebar' ? 'Left sidebar' : 'Right sidebar';
                    $diagnostics[] = ['code' => 'branding_region_overflow', 'message' => "Branding in {$label} does not fit. Resize or move it.", 'component_id' => $placements[$item['index']]['id']];
                }
            }
        }
        $margins = ['top' => $margin + $header + $headerGap, 'right' => $margin + $right + $rightGap, 'bottom' => $margin + $footer + $footerGap, 'left' => $margin + $left + $leftGap];
        $regionNodes = [];
        foreach (self::REGIONS as $region) {
            $regionNodes[$region] = ['width_mm' => $sizes[$region]['width_mm'], 'height_mm' => $sizes[$region]['height_mm'], 'components' => []];
            foreach ($regions[$region] as $item) {
                $regionNodes[$region]['components'][] = $placements[$item['index']];
            }
        }
        if ($includeDiagnostics && array_key_exists('branding_layout_version', $document)) {
            $diagnostics = $this->diagnostics($document);
        }

        return [
            'content_width_mm' => $contentWidth,
            'content_height_mm' => $contentHeight,
            'page_width_mm' => $pageWidth,
            'page_height_mm' => $pageHeight,
            'body' => ['x_mm' => $margin + $left + $leftGap, 'y_mm' => $margin + $header + $headerGap, 'width_mm' => $bodyWidth, 'height_mm' => $bodyHeight],
            'regions' => $regionNodes,
            'placements' => $placements,
            'diagnostics' => $diagnostics,
            'page_margins_mm' => $margins,
        ];
    }

    private function finite(mixed $value): float
    {
        return is_numeric($value) && is_finite((float) $value) ? (float) $value : NAN;
    }

    private function containsDynamicContent(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsDynamicContent($item)) {
                    return true;
                }
            }

            return false;
        }

        return is_string($value) && preg_match('/\{\{\s*[a-zA-Z0-9_.]+\s*\}\}/', $value) === 1;
    }
}

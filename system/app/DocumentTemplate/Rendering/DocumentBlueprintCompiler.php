<?php

namespace App\DocumentTemplate\Rendering;

use App\DocumentTemplate\DocumentBrandingLayout;
use App\DocumentTemplate\Enums\LayoutParadigm;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;
use InvalidArgumentException;

final class DocumentBlueprintCompiler
{
    public function __construct(
        private readonly ComponentRendererRegistry $renderers,
        private readonly DocumentBrandingLayout $brandingLayout = new DocumentBrandingLayout,
    ) {}

    /** @param array<string, mixed> $document */
    public function compile(array $document): string
    {
        if (array_key_exists('branding_layout_version', $document)) {
            return $this->compileVersionedFlow($document);
        }
        foreach (is_array($document['components'] ?? null) ? $document['components'] : [] as $component) {
            if (is_array($component) && (($component['placement'] ?? 'body') !== 'body' || (array_key_exists('branding_group', $component) && ($component['branding_group'] ?? null) !== null))) {
                throw new InvalidArgumentException('Non-body placement and branding groups require branding layout version 1.');
            }
        }

        $page = is_array($document['page'] ?? null) ? $document['page'] : [];
        $margin = (float) ($page['margin_mm'] ?? 0);
        $width = (float) ($page['width_mm'] ?? 210) - ($margin * 2);
        $height = (float) ($page['height_mm'] ?? 297) - ($margin * 2);
        $paradigm = LayoutParadigm::tryFrom((string) ($document['layout_paradigm'] ?? 'absolute')) ?? LayoutParadigm::Absolute;
        $components = [];
        $templates = is_array($document['component_templates'] ?? null) ? $document['component_templates'] : [];

        foreach (is_array($document['components'] ?? null) ? $document['components'] : [] as $component) {
            if (! is_array($component)) {
                continue;
            }
            $components[] = $this->compileComponent($component, $paradigm, $templates);
        }

        if ($paradigm === LayoutParadigm::Flow) {
            return '<div class="print-template document-flow-builder" style="position:relative;width:'.$width.'mm;margin:0 auto;display:block;">'.implode('', $components).'</div>';
        }

        return '<div class="print-template result-sheet-builder" style="position:relative;width:'.$width.'mm;min-height:'.$height.'mm;margin:0 auto;">'.implode('', $components).'</div>';
    }

    /** @param array<string, mixed> $document */
    private function compileVersionedFlow(array $document): string
    {
        $layout = $this->brandingLayout->calculate($document, false);
        $errors = $this->brandingLayout->diagnostics($document);
        if ($errors !== []) {
            throw new InvalidArgumentException($errors[0]['message']);
        }

        $templates = is_array($document['component_templates'] ?? null) ? $document['component_templates'] : [];
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $body = [];
        $fixed = [];
        foreach ($components as $index => $component) {
            if (! is_array($component)) {
                continue;
            }
            $placement = $component['placement'] ?? 'body';
            $style = $this->versionedStyle($component, $placement, $layout['placements'][$index] ?? null, $layout);
            $html = $this->compileVersionedComponent($component, $templates, $style, $placement);
            if ($placement === 'body') {
                $body[] = $html;
            } else {
                $fixed[] = $html;
            }
        }

        $margins = $layout['page_margins_mm'];
        $pageStyle = '@page{margin:'.$margins['top'].'mm '.$margins['right'].'mm '.$margins['bottom'].'mm '.$margins['left'].'mm;}';
        $bodyStyle = 'box-sizing:border-box;width:'.$layout['body']['width_mm'].'mm;margin:0 auto;display:block;';

        return '<style>'.$pageStyle.'</style>'.implode('', $fixed)
            .'<div class="print-template document-branding-body" data-nexiam-branding-body="1" data-nexiam-branding-body-width-mm="'.$layout['body']['width_mm'].'" data-nexiam-branding-body-height-mm="'.$layout['body']['height_mm'].'" style="'.$bodyStyle.'">'.implode('', $body).'</div>';
    }

    /** @param array<string, mixed> $component @param array<string, mixed> $templates */
    private function compileVersionedComponent(array $component, array $templates, string $style, string $placement): string
    {
        $type = (string) ($component['type'] ?? '');
        $renderer = $this->renderers->get($type);
        if ($renderer === null) {
            throw new InvalidArgumentException("Unsupported document component type [{$type}].");
        }
        $props = is_array($component['props'] ?? null) ? $component['props'] : [];
        $customTemplate = is_array($templates[$type] ?? null) ? trim((string) ($templates[$type]['html'] ?? '')) : '';
        $isStaticWrapper = in_array($placement, ['header', 'footer', 'left_sidebar', 'right_sidebar'], true)
            && in_array($type, ['header', 'footer'], true);
        $innerStyle = 'position:relative;display:block;box-sizing:border-box;width:100%;height:100%;margin:0;padding:0;';
        if ($type === 'spacer' && $placement === 'body' && $customTemplate === '') {
            $html = '<div class="result-sheet-spacer" style="'.$style.'">&#160;</div>';
        } elseif ($customTemplate !== '') {
            if (ResultSheetBuilderSchema::templateDiagnostics($customTemplate) !== []) {
                throw new InvalidArgumentException("Component template [{$type}] is invalid.");
            }
            $html = '<div style="'.($isStaticWrapper ? $innerStyle : $style).'">'.$this->renderComponentTemplate($customTemplate, $component, $props).'</div>';
        } else {
            $component['_render_style'] = $isStaticWrapper ? $innerStyle : $style;
            $html = $renderer->renderHtml($component, $props, LayoutParadigm::Flow);
        }
        if ($isStaticWrapper) {
            $html = '<div style="'.$style.'">'.$html.'</div>';
        }
        if (! in_array($placement, ['header', 'footer', 'left_sidebar', 'right_sidebar'], true)) {
            return $html;
        }
        $id = e((string) ($component['id'] ?? 'branding-component'));
        $width = (float) ($component['w'] ?? 0);
        $height = (float) ($component['h'] ?? 0);
        $attributes = ' data-nexiam-branding-box="1" data-nexiam-branding-id="'.$id.'" data-nexiam-branding-width-mm="'.$width.'" data-nexiam-branding-height-mm="'.$height.'"';

        return preg_replace('/^<([a-z][a-z0-9-]*)\\b/i', '<$1'.$attributes, $html, 1) ?? $html;
    }

    /** @param array<string, mixed> $component @param array<string, float>|null $position @param array<string, mixed> $layout */
    private function versionedStyle(array $component, string $placement, ?array $position, array $layout): string
    {
        $type = (string) ($component['type'] ?? '');
        $props = is_array($component['props'] ?? null) ? $component['props'] : [];
        $appearance = is_array($props['appearance'] ?? null) ? $props['appearance'] : [];
        $spacing = is_array($props['spacing'] ?? null) ? $props['spacing'] : [];
        $typography = is_array($props['typography'] ?? null) ? $props['typography'] : [];
        $border = (float) ($appearance['border_width_px'] ?? 0) > 0
            ? (float) $appearance['border_width_px'].'px '.e((string) ($appearance['border_style'] ?? 'solid')).' '.e((string) ($appearance['border_color'] ?? '#cbd5e1'))
            : '0 solid transparent';
        $base = 'box-sizing:border-box;padding:'.(float) ($spacing['padding_mm'] ?? 2).'mm;font-family:'.e((string) ($typography['font_family'] ?? 'Arial, Helvetica, sans-serif')).';font-size:'.(float) ($typography['font_size_pt'] ?? 10).'pt;font-weight:'.(int) ($typography['font_weight'] ?? 400).';color:'.e((string) ($typography['text_color'] ?? '#0f172a')).';text-align:'.e((string) ($typography['text_align'] ?? 'left')).';line-height:'.(float) ($typography['line_height'] ?? 1.2).';letter-spacing:'.(float) ($typography['letter_spacing_px'] ?? 0).'px;background-color:'.e((string) ($appearance['background_color'] ?? 'transparent')).';border:'.$border.';border-radius:'.(float) ($appearance['border_radius_mm'] ?? 0).'mm;';
        $width = (float) ($component['w'] ?? 0);
        $height = (float) ($component['h'] ?? 0);
        $intrinsicWidth = (float) ($props['intrinsic_width'] ?? 0);
        $intrinsicHeight = (float) ($props['intrinsic_height'] ?? 0);
        $fitScale = $type === 'image' && $intrinsicWidth > 0 && $intrinsicHeight > 0
            ? min($width / $intrinsicWidth, $height / $intrinsicHeight)
            : 1.0;
        $imageWidth = $type === 'image' ? $intrinsicWidth * $fitScale : $width;
        $imageHeight = $type === 'image' ? $intrinsicHeight * $fitScale : $height;
        if ($placement === 'body') {
            if ($type === 'spacer') {
                return 'position:relative;display:block;box-sizing:border-box;width:100%;height:'.$height.'mm;min-height:'.$height.'mm;margin:0 0 4mm;page-break-inside:avoid;'.$base.'padding:0;';
            }
            if ($type === 'image') {
                return 'position:relative;display:block;max-width:100%;width:'.$imageWidth.'mm;height:'.$imageHeight.'mm;margin:0 auto 4mm;page-break-inside:avoid;'.$base.'padding:0;';
            }

            $pageBreak = in_array($type, ['signature', 'field'], true) ? 'avoid' : 'auto';
            $wordWrap = in_array($type, ['text', 'paragraph', 'field', 'signature', 'data_table', 'note', 'footer'], true) ? 'overflow-wrap:break-word;word-wrap:break-word;' : '';

            return 'position:relative;display:block;box-sizing:border-box;width:100%;height:auto;margin:0 0 4mm;page-break-inside:'.$pageBreak.';'.$wordWrap.$base;
        }

        $position ??= ['id' => '', 'x_mm' => 0, 'y_mm' => 0, 'width_mm' => $width, 'height_mm' => $height];
        $page = is_array($layout['page_margins_mm'] ?? null) ? $layout['page_margins_mm'] : [];
        $pageWidth = (float) ($layout['page_width_mm'] ?? 0);
        $pageHeight = (float) ($layout['page_height_mm'] ?? 0);
        $boxWidth = (float) $position['width_mm'];
        $boxHeight = (float) $position['height_mm'];
        $widthMm = $type === 'image' ? $imageWidth : $boxWidth;
        $heightMm = $type === 'image' ? $imageHeight : $boxHeight;
        $xMm = (float) $position['x_mm'] + ($boxWidth - $widthMm) / 2;
        $yMm = (float) $position['y_mm'] + ($boxHeight - $heightMm) / 2;
        $top = $yMm - (float) ($page['top'] ?? 0);
        $left = $xMm - (float) ($page['left'] ?? 0);
        $coordinates = match ($placement) {
            'footer' => 'left:'.$left.'mm;bottom:'.($pageHeight - (float) ($page['bottom'] ?? 0) - ($yMm + $heightMm)).'mm;',
            'right_sidebar' => 'right:'.($pageWidth - (float) ($page['right'] ?? 0) - ($xMm + $widthMm)).'mm;top:'.$top.'mm;',
            default => 'left:'.$left.'mm;top:'.$top.'mm;',
        };

        return 'position:fixed;display:block;'.$coordinates.'width:'.$widthMm.'mm;height:'.$heightMm.'mm;margin:0;overflow:visible;z-index:1;'.$base.($type === 'image' ? 'padding:0;' : '');
    }

    /** @param array<string, mixed> $document @return list<string> */
    public function usedBindings(array $document): array
    {
        $bindings = [];
        $walk = function (mixed $value) use (&$walk, &$bindings): void {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $walk($item);
                }

                return;
            }
            if (! is_string($value)) {
                return;
            }
            preg_match_all('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', $value, $matches);
            foreach ($matches[1] ?? [] as $binding) {
                $bindings[$binding] = true;
            }
        };
        $walk($document);

        foreach (is_array($document['components'] ?? null) ? $document['components'] : [] as $component) {
            if (! is_array($component) || ! is_string($component['type'] ?? null)) {
                continue;
            }
            $renderer = $this->renderers->get($component['type']);
            if ($renderer === null) {
                continue;
            }
            $props = is_array($component['props'] ?? null) ? $component['props'] : [];
            foreach ($renderer->implicitBindings($props) as $binding) {
                if ($binding !== '') {
                    $bindings[$binding] = true;
                }
            }
        }

        $keys = array_keys($bindings);
        sort($keys);

        return $keys;
    }

    /** @param array<string, mixed> $component @param array<string, array<string, mixed>> $templates */
    private function compileComponent(array $component, LayoutParadigm $paradigm, array $templates): string
    {
        $type = (string) ($component['type'] ?? '');
        $renderer = $this->renderers->get($type);
        if ($renderer === null) {
            return '';
        }
        $props = is_array($component['props'] ?? null) ? $component['props'] : [];
        $style = $this->componentStyle($component, $props, $paradigm, $type);
        $customTemplate = is_array($templates[$type] ?? null) ? trim((string) ($templates[$type]['html'] ?? '')) : '';
        if ($customTemplate !== '') {
            if (class_exists(ResultSheetBuilderSchema::class)
                && ResultSheetBuilderSchema::templateDiagnostics($customTemplate) !== []) {
                return '';
            }

            return '<div style="'.$style.'">'.$this->renderComponentTemplate($customTemplate, $component, $props).'</div>';
        }
        $component['_render_style'] = $style;

        return $renderer->renderHtml($component, $props, $paradigm);
    }

    /** @param array<string, mixed> $component @param array<string, mixed> $props */
    private function renderComponentTemplate(string $template, array $component, array $props): string
    {
        $slots = [
            '{{slot:title}}' => e((string) ($props['title'] ?? '{{institution_name}}')),
            '{{slot:subtitle}}' => e((string) ($props['subtitle'] ?? '{{institution_exam_name}}')),
            '{{slot:label}}' => e((string) ($props['label'] ?? $component['type'] ?? 'Field')),
            '{{slot:value}}' => e((string) (($props['binding'] ?? '') !== '' ? '{{'.$props['binding'].'}}' : 'Sample value')),
            '{{slot:text}}' => e((string) ($props['text'] ?? $props['title'] ?? 'Sample value')),
        ];

        return strtr($template, $slots);
    }

    /** @param array<string, mixed> $component @param array<string, mixed> $props */
    private function componentStyle(array $component, array $props, LayoutParadigm $paradigm, string $type): string
    {
        $typography = is_array($props['typography'] ?? null) ? $props['typography'] : [];
        $appearance = is_array($props['appearance'] ?? null) ? $props['appearance'] : [];
        $spacing = is_array($props['spacing'] ?? null) ? $props['spacing'] : [];
        $borderWidth = (float) ($appearance['border_width_px'] ?? 0);
        $border = $borderWidth > 0
            ? $borderWidth.'px '.e((string) ($appearance['border_style'] ?? 'solid')).' '.e((string) ($appearance['border_color'] ?? '#cbd5e1'))
            : '0 solid transparent';
        $appearanceStyle = 'padding:'.(float) ($spacing['padding_mm'] ?? 2).'mm;font-family:'.e((string) ($typography['font_family'] ?? 'Arial, Helvetica, sans-serif')).';font-size:'.(float) ($typography['font_size_pt'] ?? 10).'pt;font-weight:'.(int) ($typography['font_weight'] ?? 400).';color:'.e((string) ($typography['text_color'] ?? '#0f172a')).';text-align:'.e((string) ($typography['text_align'] ?? 'left')).';line-height:'.(float) ($typography['line_height'] ?? 1.2).';letter-spacing:'.(float) ($typography['letter_spacing_px'] ?? 0).'px;background-color:'.e((string) ($appearance['background_color'] ?? 'transparent')).';border:'.$border.';border-radius:'.(float) ($appearance['border_radius_mm'] ?? 0).'mm;overflow:hidden;';

        if ($paradigm === LayoutParadigm::Flow) {
            $special = match ($type) {
                'signature' => 'position:relative;box-sizing:border-box;width:100%;page-break-inside:avoid;margin-top:6mm;',
                'data_table' => 'position:relative;box-sizing:border-box;width:100%;margin-bottom:4mm;',
                'dynamic_qr' => 'position:relative;box-sizing:border-box;width:'.(float) ($component['w'] ?? 0).'mm;height:'.(float) ($component['h'] ?? 0).'mm;max-width:100%;margin:0 auto 4mm;page-break-inside:avoid;',
                default => 'position:relative;box-sizing:border-box;width:100%;margin-bottom:4mm;page-break-inside:avoid;',
            };

            return $special.$appearanceStyle;
        }

        if ($type === 'dynamic_qr') {
            return 'position:absolute;box-sizing:border-box;left:'.(float) ($component['x'] ?? 0).'mm;top:'.(float) ($component['y'] ?? 0).'mm;width:'.(float) ($component['w'] ?? 0).'mm;height:'.(float) ($component['h'] ?? 0).'mm;'.$appearanceStyle;
        }

        return 'position:absolute;box-sizing:border-box;left:'.(float) ($component['x'] ?? 0).'mm;top:'.(float) ($component['y'] ?? 0).'mm;width:'.(float) ($component['w'] ?? 0).'mm;min-height:'.(float) ($component['h'] ?? 0).'mm;'.$appearanceStyle;

    }
}

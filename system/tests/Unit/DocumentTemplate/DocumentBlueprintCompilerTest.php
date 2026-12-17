<?php

use App\DocumentTemplate\Rendering\ComponentRendererRegistry;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Rendering\ReportHtmlContextFiller;
use App\Printing\DomPdfPrintRenderer;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;

test('it compiles absolute document blueprints using positioned components', function (): void {
    $compiler = new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults());
    $html = $compiler->compile([
        'layout_paradigm' => 'absolute',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 10],
        'components' => [[
            'type' => 'text',
            'x' => 5,
            'y' => 7,
            'w' => 80,
            'h' => 12,
            'props' => ['text' => 'Absolute content'],
        ]],
    ]);

    expect($html)
        ->toContain('<div class="print-template result-sheet-builder" style="position:relative;width:190mm;min-height:277mm;margin:0 auto;">')
        ->toContain('position:absolute;box-sizing:border-box;left:5mm;top:7mm;width:80mm;min-height:12mm;');
});

test('it compiles report components in normal flow with repeating table headers', function (): void {
    $compiler = new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults());
    $html = $compiler->compile([
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 10],
        'components' => [
            [
                'type' => 'kpi_grid',
                'props' => [
                    'metrics' => [
                        ['label' => 'Total Examinees', 'binding' => 'total_examinees'],
                        ['label' => 'Total Passed', 'binding' => 'total_passed'],
                    ],
                ],
            ],
            [
                'type' => 'data_table',
                'props' => [
                    'repeat_key' => 'applicants',
                    'columns' => [
                        ['key' => 'name', 'label' => 'Applicant Name'],
                        ['key' => 'score', 'label' => 'Score'],
                    ],
                ],
            ],
        ],
    ]);

    expect($html)
        ->toContain('<div class="print-template document-flow-builder" style="position:relative;width:190mm;margin:0 auto;display:block;">')
        ->toContain('display:table-header-group')
        ->toContain('Total Examinees')
        ->toContain('{{total_examinees}}')
        ->toContain('<section class="report-data-table"')
        ->toContain('Applicant Name')
        ->toContain('{{applicants.name}}')
        ->toContain('page-break-inside:avoid;')
        ->not->toContain('position:absolute');
});

test('versioned branding repeats in real multipage PDFs while body table rows occur once', function (): void {
    $components = [
        ['id' => 'header', 'type' => 'header', 'w' => 120, 'h' => 18, 'placement' => 'header', 'props' => ['title' => 'HEADERMARK', 'subtitle' => '']],
        ['id' => 'footer', 'type' => 'footer', 'w' => 120, 'h' => 12, 'placement' => 'footer', 'props' => ['text' => 'FOOTERMARK']],
        ['id' => 'left', 'type' => 'text', 'w' => 20, 'h' => 12, 'placement' => 'left_sidebar', 'props' => ['text' => 'LEFT']],
        ['id' => 'right', 'type' => 'text', 'w' => 20, 'h' => 12, 'placement' => 'right_sidebar', 'props' => ['text' => 'RIGHT']],
        ['id' => 'page-count', 'type' => 'text', 'w' => 120, 'h' => 8, 'placement' => 'body', 'props' => ['text' => 'PAGECOUNT {{page_i}} OF {{page_all}}']],
        ['id' => 'rows', 'type' => 'data_table', 'w' => 180, 'h' => 10, 'placement' => 'body', 'props' => ['repeat_key' => 'applicants', 'columns' => [['key' => 'name', 'label' => 'Applicant']]]],
    ];
    foreach ($components as $index => $component) {
        $components[$index]['props'] = ResultSheetBuilderSchema::normalizeProps($component['type'], $component['props']);
    }
    $html = (new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults()))->compile([
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => $components,
    ]);
    $rows = array_map(static fn (int $index): array => ['name' => 'ROW-'.sprintf('%03d', $index)], range(1, 100));
    $html = (new ReportHtmlContextFiller)->fill($html, ['applicants' => $rows]);
    $pdf = app(DomPdfPrintRenderer::class)->render($html);
    $path = tempnam(sys_get_temp_dir(), 'branding-layout-');
    if ($path === false) {
        throw new RuntimeException('Unable to create PDF text extraction file.');
    }
    try {
        file_put_contents($path, $pdf);
        $text = shell_exec('pdftotext '.escapeshellarg($path).' - 2>/dev/null') ?? '';
        $bbox = shell_exec('pdftotext -bbox '.escapeshellarg($path).' - 2>/dev/null') ?? '';
    } finally {
        @unlink($path);
    }
    preg_match_all('/<page\\b[^>]*>(.*?)<\\/page>/si', $bbox, $bboxPageMatches);
    $bboxPages = $bboxPageMatches[1];
    $pages = array_values(array_filter(explode("\f", $text), static fn (string $page): bool => trim($page) !== ''));
    $coordinates = ['HEADERMARK' => [], 'FOOTERMARK' => [], 'LEFT' => [], 'RIGHT' => []];
    foreach ($bboxPages as $page) {
        preg_match_all('/<word\\b(?=[^>]*\\bxMin="([^"]+)")(?=[^>]*\\byMin="([^"]+)")[^>]*>(.*?)<\\/word>/si', $page, $words, PREG_SET_ORDER);
        foreach ($words as $word) {
            $label = trim(html_entity_decode(strip_tags($word[3]), ENT_QUOTES | ENT_HTML5));
            if (array_key_exists($label, $coordinates)) {
                $coordinates[$label][] = [(float) $word[1], (float) $word[2]];
            }
        }
    }

    expect(count($pages))->toBeGreaterThanOrEqual(3)
        ->and(count($bboxPages))->toBe(count($pages))
        ->and(array_filter($pages, static fn (string $page): bool => str_contains($page, 'HEADERMARK')))->toHaveCount(count($pages))
        ->and(array_filter($pages, static fn (string $page): bool => str_contains($page, 'FOOTERMARK')))->toHaveCount(count($pages))
        ->and(array_filter($pages, static fn (string $page): bool => str_contains($page, 'LEFT')))->toHaveCount(count($pages))
        ->and(array_filter($pages, static fn (string $page): bool => str_contains($page, 'RIGHT')))->toHaveCount(count($pages))
        ->and(array_filter($pages, static fn (string $page): bool => str_contains($page, 'Applicant')))->toHaveCount(count($pages));
    expect($pages[0])->toMatch('/PAGECOUNT 1 OF '.count($pages).'/');
    for ($index = 1; $index <= 100; $index++) {
        expect(substr_count($text, 'ROW-'.sprintf('%03d', $index)))->toBe(1);
    }
    expect(str_contains($pages[array_key_last($pages)], 'ROW-100'))->toBeTrue();

    foreach ($coordinates as $label => $positions) {
        expect($positions)->toHaveCount(count($pages), "{$label} must appear once per page.");
        $xValues = array_column($positions, 0);
        $yValues = array_column($positions, 1);
        expect(max($xValues) - min($xValues))->toBeLessThanOrEqual(1.0)
            ->and(max($yValues) - min($yValues))->toBeLessThanOrEqual(1.0);
    }
});
test('body page counters do not repeat over content that continues after their marker', function (): void {
    $paragraphs = str_repeat('<p>Body continuation text remains untouched across pages.</p>', 150);
    $html = '<!doctype html><html><head><style>@page{size:A4}body{margin:0;font:10pt Helvetica}.page-marker{position:absolute;left:150mm;top:100mm}.body-copy{width:60mm}</style></head><body><div class="page-marker">Page {{page_i}} of {{page_all}}</div><main class="body-copy">'.$paragraphs.'</main></body></html>';
    $html = (new ReportHtmlContextFiller)->fill($html, []);
    $pdf = app(DomPdfPrintRenderer::class)->render($html);
    $path = tempnam(sys_get_temp_dir(), 'page-marker-continuation-');
    if ($path === false) {
        throw new RuntimeException('Unable to create page-marker continuation PDF.');
    }

    try {
        file_put_contents($path, $pdf);
        $text = shell_exec('pdftotext -layout '.escapeshellarg($path).' - 2>/dev/null') ?? '';
    } finally {
        @unlink($path);
    }

    $pages = array_values(array_filter(explode("\f", $text), static fn (string $page): bool => trim($page) !== ''));
    $pageCount = count($pages);
    expect($pageCount)->toBeGreaterThanOrEqual(3);
    $firstPage = preg_replace('/\s+/', ' ', $pages[0]) ?? $pages[0];
    expect($firstPage)->toContain("Page 1 of {$pageCount}");

    foreach (array_slice($pages, 1) as $page) {
        $normalizedPage = preg_replace('/\s+/', ' ', $page) ?? $page;
        expect($normalizedPage)
            ->toContain('Body continuation text remains untouched across pages.')
            ->not->toMatch('/\b\d+\b/');
    }
});

test('branding-only flow document renders exactly one page', function (): void {
    $html = (new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults()))->compile([
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [
            ['id' => 'header-only', 'type' => 'text', 'w' => 100, 'h' => 12, 'placement' => 'header', 'props' => ResultSheetBuilderSchema::normalizeProps('text', ['text' => 'ONLY BRANDING'])],
        ],
    ]);
    $pdf = app(DomPdfPrintRenderer::class)->render($html);
    $path = tempnam(sys_get_temp_dir(), 'branding-one-page-');
    if ($path === false) {
        throw new RuntimeException('Unable to create PDF page-count file.');
    }
    try {
        file_put_contents($path, $pdf);
        $bbox = shell_exec('pdftotext -bbox '.escapeshellarg($path).' - 2>/dev/null') ?? '';
    } finally {
        @unlink($path);
    }
    preg_match_all('/<page\\b/', $bbox, $matches);

    expect(count($matches[0]))->toBe(1)
        ->and($bbox)->toContain('ONLY')
        ->and($bbox)->toContain('BRANDING');
});

test('versioned image compiler contain-fits an authorized raster inside its declared box', function (): void {
    $html = (new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults()))->compile([
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [[
            'id' => 'portrait-mark',
            'type' => 'image',
            'w' => 40,
            'h' => 20,
            'placement' => 'header',
            'props' => [
                'asset_id' => '123e4567-e89b-42d3-a456-426614174000',
                'src' => 'data:image/png;base64,AAAA',
                'intrinsic_width' => 100,
                'intrinsic_height' => 100,
            ],
        ]],
    ]);

    expect($html)
        ->toContain('width:20mm;height:20mm')
        ->toContain('object-fit:contain')
        ->toContain('data-nexiam-branding-width-mm="40"');
});
test('real renderer rejects branding text whose measured frame exceeds its declared height', function (): void {
    $component = [
        'id' => 'oversized-brand',
        'type' => 'text',
        'w' => 100,
        'h' => 8,
        'placement' => 'header',
        'props' => ResultSheetBuilderSchema::normalizeProps('text', [
            'text' => 'Oversized branding line',
            'typography' => ['font_size_pt' => 30, 'line_height' => 1.2],
        ]),
    ];
    $html = (new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults()))->compile([
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [$component],
    ]);

    expect(fn () => app(DomPdfPrintRenderer::class)->render($html))
        ->toThrow(RuntimeException::class, 'exceeds its declared bounds');
});

test('versioned body spacers preserve their configured separation in rendered PDFs', function (): void {
    $compiler = new DocumentBlueprintCompiler(ComponentRendererRegistry::withDefaults());
    $html = $compiler->compile([
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [
            ['id' => 'before', 'type' => 'text', 'w' => 180, 'h' => 10, 'placement' => 'body', 'props' => ResultSheetBuilderSchema::normalizeProps('text', ['text' => 'SPACERSTART'])],
            ['id' => 'body-spacer', 'type' => 'spacer', 'w' => 20, 'h' => 35, 'placement' => 'body', 'props' => []],
            ['id' => 'after', 'type' => 'text', 'w' => 180, 'h' => 10, 'placement' => 'body', 'props' => ResultSheetBuilderSchema::normalizeProps('text', ['text' => 'SPACEREND'])],
        ],
    ]);
    $pdf = app(DomPdfPrintRenderer::class)->render($html);
    $path = tempnam(sys_get_temp_dir(), 'body-spacer-');
    if ($path === false) {
        throw new RuntimeException('Unable to create PDF spacer measurement file.');
    }
    try {
        file_put_contents($path, $pdf);
        $bbox = shell_exec('pdftotext -bbox '.escapeshellarg($path).' - 2>/dev/null') ?? '';
    } finally {
        @unlink($path);
    }
    preg_match_all('/<word\\b(?=[^>]*\\byMin="([^"]+)")[^>]*>(.*?)<\\/word>/si', $bbox, $matches, PREG_SET_ORDER);
    $positions = [];
    foreach ($matches as $match) {
        $label = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5));
        if (in_array($label, ['SPACERSTART', 'SPACEREND'], true)) {
            $positions[$label] = (float) $match[1];
        }
    }

    expect($positions)->toHaveKeys(['SPACERSTART', 'SPACEREND'])
        ->and($positions['SPACEREND'] - $positions['SPACERSTART'])->toBeGreaterThanOrEqual(90.0);
});

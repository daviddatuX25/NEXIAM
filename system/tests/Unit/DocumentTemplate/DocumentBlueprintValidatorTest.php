<?php

use App\DocumentTemplate\DocumentBrandingLayout;
use App\DocumentTemplate\Validation\DocumentBlueprintValidator;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;

beforeEach(function (): void {
    $this->validator = new DocumentBlueprintValidator;
});

test('absolute blueprints report printable overflow and overlapping components', function (): void {
    $overflow = [
        'layout_paradigm' => 'absolute',
        'components' => [
            ResultSheetBuilderSchema::component('data_table', 0, 0, 180, 600, [
                'columns' => [['label' => 'Name', 'binding' => 'first_name']],
            ], 'table'),
        ],
    ];
    $overlap = [
        'layout_paradigm' => 'absolute',
        'components' => [
            ResultSheetBuilderSchema::component('text', 0, 0, 50, 20, [], 'first'),
            ResultSheetBuilderSchema::component('text', 25, 10, 50, 20, [], 'second'),
        ],
    ];

    expect(array_column($this->validator->validate($overflow), 'code'))->toContain('overflow')
        ->and(array_column($this->validator->validate($overlap), 'code'))->toContain('overlap');
});

test('flow blueprints allow multi-page tables and vertically stacked blocks sharing a y coordinate', function (): void {
    $document = [
        'layout_paradigm' => 'flow',
        'components' => [
            ResultSheetBuilderSchema::component('data_table', 0, 0, 180, 600, [
                'columns' => [
                    ['label' => 'Applicant', 'binding' => 'first_name'],
                    ['label' => 'Course', 'binding' => 'course_applied_code'],
                ],
            ], 'table'),
            ResultSheetBuilderSchema::component('kpi_grid', 0, 0, 180, 600, [
                'columns' => [['label' => 'Applicants', 'binding' => 'applicant_reference']],
            ], 'kpis'),
        ],
    ];

    expect($this->validator->validate($document))->toBe([]);
});

test('versioned branding normalization preserves markers and placements and checks region geometry', function (): void {
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [
            ['id' => 'masthead', 'type' => 'text', 'w' => 80, 'h' => 10, 'placement' => 'header', 'branding_group' => 'identity', 'props' => ['text' => 'NEXIAM']],
            ['id' => 'body-copy', 'type' => 'paragraph', 'w' => 186, 'h' => 10, 'placement' => 'body', 'props' => ['text' => 'Read naturally.']],
        ],
    ];
    $normalized = ResultSheetBuilderSchema::normalize($document);

    expect($normalized['branding_layout_version'])->toBe(1)
        ->and($normalized['components'][0]['placement'])->toBe('header')
        ->and($normalized['components'][0]['branding_group'])->toBe('identity')
        ->and($this->validator->validate($document))->toBe([]);
});

test('versioned branding rejects unsupported placement, dynamic branding, incompatible groups, and invalid geometry', function (): void {
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'components' => [
            ['id' => 'bad-place', 'type' => 'text', 'w' => 30, 'h' => 8, 'placement' => 'floating', 'props' => ['text' => 'Bad']],
            ['id' => 'dynamic', 'type' => 'text', 'w' => 30, 'h' => 8, 'placement' => 'header', 'branding_group' => 'shared', 'props' => ['text' => 'Hi {{family_name}}']],
            ['id' => 'bad-dimension', 'type' => 'image', 'w' => INF, 'h' => 8, 'placement' => 'footer', 'branding_group' => 'shared', 'props' => []],
        ],
    ];
    $codes = array_column($this->validator->validate($document), 'code');

    expect($codes)->toContain('branding_placement', 'branding_dynamic_content', 'branding_geometry', 'branding_group_region');
});

test('unsupported branding version and absolute branding require explicit flow conversion', function (): void {
    $unsupported = ['branding_layout_version' => 2, 'layout_paradigm' => 'flow', 'components' => []];
    $absolute = ['branding_layout_version' => 1, 'layout_paradigm' => 'absolute', 'components' => []];

    expect(array_column($this->validator->validate($unsupported), 'code'))->toContain('branding_version')
        ->and(array_column($this->validator->validate($absolute), 'code'))->toContain('branding_layout_paradigm');
});

test('branding group identity can remain when a static component moves to body', function (): void {
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'components' => [
            ['id' => 'label', 'type' => 'text', 'w' => 80, 'h' => 10, 'placement' => 'body', 'branding_group' => 'letterhead', 'props' => ['text' => 'NEXIAM']],
        ],
    ];

    expect(array_column($this->validator->validate($document), 'code'))->not->toContain('branding_group');
});

test('layout calculator shares the reserved region gap and remaining body rectangle', function (): void {
    $layout = (new DocumentBrandingLayout)->calculate([
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [
            ['id' => 'header-a', 'type' => 'text', 'w' => 80, 'h' => 10, 'placement' => 'header'],
            ['id' => 'header-b', 'type' => 'text', 'w' => 100, 'h' => 6, 'placement' => 'header'],
            ['id' => 'footer', 'type' => 'text', 'w' => 100, 'h' => 8, 'placement' => 'footer'],
            ['id' => 'left', 'type' => 'text', 'w' => 30, 'h' => 30, 'placement' => 'left_sidebar'],
            ['id' => 'right', 'type' => 'text', 'w' => 20, 'h' => 30, 'placement' => 'right_sidebar'],
        ],
    ]);

    expect($layout['body'])->toMatchArray(['x_mm' => 46.0, 'y_mm' => 36.0, 'width_mm' => 128.0, 'height_mm' => 237.0])
        ->and($layout['page_margins_mm'])->toMatchArray(['top' => 36.0, 'right' => 36.0, 'bottom' => 24.0, 'left' => 46.0])
        ->and($layout['regions']['header']['height_mm'])->toBe(20.0);
});

test('branding sidebars reject stacks exceeding the usable body rectangle', function (): void {
    $layout = new DocumentBrandingLayout;
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 100, 'margin_mm' => 10],
        'components' => [
            ['id' => 'left-a', 'type' => 'text', 'w' => 20, 'h' => 25, 'placement' => 'left_sidebar'],
            ['id' => 'left-b', 'type' => 'text', 'w' => 20, 'h' => 25, 'placement' => 'left_sidebar'],
            ['id' => 'right-a', 'type' => 'text', 'w' => 20, 'h' => 25, 'placement' => 'right_sidebar'],
            ['id' => 'right-b', 'type' => 'text', 'w' => 20, 'h' => 25, 'placement' => 'right_sidebar'],
            ['id' => 'header', 'type' => 'text', 'w' => 50, 'h' => 10, 'placement' => 'header'],
            ['id' => 'footer', 'type' => 'text', 'w' => 50, 'h' => 10, 'placement' => 'footer'],
        ],
    ];

    expect($layout->diagnostics($document))
        ->toContain(['code' => 'branding_region_overflow', 'message' => 'Branding in Left sidebar does not fit. Resize or move it.', 'component_id' => 'left-b'])
        ->toContain(['code' => 'branding_region_overflow', 'message' => 'Branding in Right sidebar does not fit. Resize or move it.', 'component_id' => 'right-b']);
});

test('body spacers taller than a fresh usable page are rejected', function (): void {
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 100, 'margin_mm' => 10],
        'components' => [
            ['id' => 'body-spacer', 'type' => 'spacer', 'w' => 20, 'h' => 81, 'placement' => 'body'],
        ],
    ];

    expect(array_column((new DocumentBrandingLayout)->diagnostics($document), 'code'))
        ->toContain('branding_body_spacer_overflow');
});

test('non-body placement and group metadata require an explicit branding version', function (): void {
    $document = [
        'layout_paradigm' => 'flow',
        'components' => [
            ['id' => 'header', 'type' => 'text', 'w' => 80, 'h' => 10, 'placement' => 'header', 'props' => ['text' => 'Legacy header']],
        ],
    ];
    $normalized = ResultSheetBuilderSchema::normalize($document);

    expect($normalized['components'][0]['placement'])->toBe('header')
        ->and(array_column($this->validator->validate($document), 'code'))->toContain('branding_version_required');
});

test('header and footer wrappers are repeating branding only after their macros are replaced', function (): void {
    $defaultHeader = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'components' => [
            ['id' => 'default-header', 'type' => 'header', 'w' => 120, 'h' => 18, 'placement' => 'header', 'props' => ['title' => '{{institution_name}}', 'subtitle' => '{{institution_exam_name}}']],
        ],
    ];
    $staticStationery = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'components' => [
            ['id' => 'static-header', 'type' => 'header', 'w' => 120, 'h' => 18, 'placement' => 'header', 'props' => ['title' => 'HEADERMARK', 'subtitle' => '']],
            ['id' => 'static-footer', 'type' => 'footer', 'w' => 120, 'h' => 12, 'placement' => 'footer', 'props' => ['text' => 'FOOTERMARK']],
        ],
    ];

    expect(array_column($this->validator->validate($defaultHeader), 'code'))->toContain('branding_dynamic_content')
        ->and($this->validator->validate($staticStationery))->toBe([]);
});

<?php

use App\DocumentTemplate\Rendering\ReportHtmlContextFiller;
use App\Reports\Surfaces\CustomDocumentSurface;

test('it escapes dynamic context values containing markup', function (): void {
    $html = '<p>{{ applicant_name }}</p><p>{{ program_title }}</p><p>{{ notes }}</p>';

    $result = (new ReportHtmlContextFiller)->fill($html, [
        'applicant_name' => '<svg onload=alert(1)>',
        'program_title' => '<script>alert(1)</script>',
        'notes' => '<svg><script>run()</script></svg>',
    ]);

    expect($result)
        ->toContain('&lt;svg onload=alert(1)&gt;')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->toContain('&lt;svg&gt;&lt;script&gt;run()&lt;/script&gt;&lt;/svg&gt;')
        ->not->toContain('<svg')
        ->not->toContain('<script>');
});

test('it renders svg markup raw for approved qr context tokens', function (): void {
    $svg = '<svg viewBox="0 0 100 100"><rect /></svg>';
    $html = '{{ qr_code_svg }}|{{ applicant_locator_qr }}|{{ verification_qr }}';

    $result = (new ReportHtmlContextFiller)->fill($html, [
        'qr_code_svg' => $svg,
        'applicant_locator_qr' => $svg,
        'verification_qr' => $svg,
    ]);

    expect($result)->toBe("$svg|$svg|$svg");
});

test('it strips an xml declaration before rendering approved qr svg markup', function (): void {
    $svg = '<svg viewBox="0 0 100 100"><rect /></svg>';

    $result = (new ReportHtmlContextFiller)->fill('{{ qr_code_svg }}', [
        'qr_code_svg' => '<?xml version="1.0"?>'.$svg,
    ]);

    expect($result)->toBe($svg)
        ->not->toContain('<?xml');
});

test('it escapes non svg values passed to the qr code token', function (): void {
    $value = '<script>alert(1)</script>';

    $result = (new ReportHtmlContextFiller)->fill('{{ qr_code_svg }}', [
        'qr_code_svg' => $value,
    ]);

    expect($result)->toBe(e($value));
});

test('it replaces pagination aliases and removes unmatched tokens', function (): void {
    $result = (new ReportHtmlContextFiller)->fill(
        'Page {{ page_i }} of {{ page_all }}; also {{ pg_i }} / {{ pg_all }}; {{ non_existent }}',
        [],
    );

    expect($result)
        ->toContain('class="nexiam-page-footer-page_i"')
        ->toContain('class="nexiam-page-footer-page_all"');
    expect(substr_count($result, 'class="nexiam-page-footer-page_i"'))->toBe(2);
    expect(substr_count($result, 'class="nexiam-page-footer-page_all"'))->toBe(2);
    expect($result)->not->toContain('>1</span>');
    expect($result)
        ->not->toContain('{{ non_existent }}')
        ->not->toContain('non_existent');
});

test('it fills a custom office roster with illustrative rows in preview html', function (): void {
    $html = '<table><tbody><tr><td>{{qualifiers.row_no}}</td><td>{{qualifiers.reference_code}}</td><td>{{qualifiers.applicant_name}}</td><td>{{qualifiers.program_code}}</td></tr></tbody></table>';
    $context = (new CustomDocumentSurface)->sampleContext();

    $result = (new ReportHtmlContextFiller)->fill($html, $context);

    expect($result)->toBe(
        '<table><tbody>'
        .'<tr><td>1</td><td>SAMPLE-001</td><td>Sample Applicant A</td><td>BSCS</td></tr>'
        .'<tr><td>2</td><td>SAMPLE-002</td><td>Sample Applicant B</td><td>BSEd</td></tr>'
        .'<tr><td>3</td><td>SAMPLE-003</td><td>Sample Applicant C</td><td>BSIT</td></tr>'
        .'</tbody></table>',
    );
});

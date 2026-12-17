<?php

use App\Support\Media\DocumentFileProcessor;
use Illuminate\Support\Str;

test('document review previews preserve each distinct PDF page in source order', function (): void {
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
    ]);
    $directory = sys_get_temp_dir().'/document-review-pages-'.Str::uuid();
    mkdir($directory, 0700);
    $source = $directory.'/source.pdf';
    $pdf = new FPDF;
    foreach (['FIRST PAGE ONLY', 'SECOND PAGE ONLY'] as $text) {
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 20);
        $pdf->Text(20, 20, $text);
    }
    file_put_contents($source, $pdf->Output('S'));

    try {
        $pages = app(DocumentFileProcessor::class)->createSafeDerivatives($source, $directory);
        expect(array_column($pages, 'source_page'))->toBe([1, 2])
            ->and($pages[0]['sha256'])->not->toBe($pages[1]['sha256']);
        foreach ($pages as $page) {
            $image = getimagesize($page['path']);
            expect($image['mime'])->toBe('image/png')
                ->and($image[0])->toBeLessThanOrEqual(1200)
                ->and($image[1])->toBeLessThanOrEqual(1200)
                ->and(hash_file('sha256', $page['path']))->toBe($page['sha256']);
        }
    } finally {
        foreach (glob($directory.'/*') as $file) {
            unlink($file);
        }
        rmdir($directory);
    }
});

test('document review rejects PDFs exceeding the supported page limit before rasterization', function (): void {
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.max_pdf_pages' => 10,
    ]);
    $directory = sys_get_temp_dir().'/document-review-page-limit-'.Str::uuid();
    mkdir($directory, 0700);
    $source = $directory.'/source.pdf';
    $pdf = new FPDF;
    for ($page = 1; $page <= 11; $page++) {
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->Text(20, 20, 'Synthetic page '.$page);
    }
    file_put_contents($source, $pdf->Output('S'));

    try {
        expect(fn () => app(DocumentFileProcessor::class)->createSafeDerivatives($source, $directory))
            ->toThrow(RuntimeException::class, 'document_pdf_page_count_rejected');
    } finally {
        foreach (glob($directory.'/*') as $file) {
            unlink($file);
        }
        rmdir($directory);
    }
});

test('document processing rejects an expired shared deadline before scanner or parser work', function (): void {
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
    ]);
    $directory = sys_get_temp_dir().'/document-processing-deadline-'.Str::uuid();
    mkdir($directory, 0700);
    $source = $directory.'/source.pdf';
    $pdf = new FPDF;
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', '', 12);
    $pdf->Text(20, 20, 'Deadline coverage');
    file_put_contents($source, $pdf->Output('S'));
    $deadline = hrtime(true) / 1_000_000_000 - 0.001;

    try {
        expect(fn () => app(DocumentFileProcessor::class)->inspect($source, $deadline))
            ->toThrow(RuntimeException::class, 'document_processing_timeout')
            ->and(fn () => app(DocumentFileProcessor::class)->createSafeDerivatives($source, $directory, $deadline))
            ->toThrow(RuntimeException::class, 'document_processing_timeout');
    } finally {
        foreach (glob($directory.'/*') as $file) {
            unlink($file);
        }
        rmdir($directory);
    }
});

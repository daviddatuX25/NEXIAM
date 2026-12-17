<?php

declare(strict_types=1);

use App\Walkthrough\Services\EdgeTtsSynthesizer;
use Illuminate\Support\Facades\File;

test('edge tts voice controller serves matching pre-cached manifest clips without external calls', function (): void {
    $manifestPath = resource_path('js/lib/walkthrough/voice-manifest.json');
    $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    $entries = $manifest['en'] ?? [];
    expect($entries)->not->toBeEmpty();

    [$hash, $relativeUrl] = [array_key_first($entries), reset($entries)];
    $expectedFile = public_path(ltrim((string) $relativeUrl, '/'));
    expect(is_file($expectedFile))->toBeTrue();

    $synth = Mockery::mock(EdgeTtsSynthesizer::class)->makePartial();
    $synth->shouldReceive('synthesize')
        ->once()
        ->with('Hello Xiam cached clip check', 'en')
        ->andReturn($expectedFile);
    app()->instance(EdgeTtsSynthesizer::class, $synth);

    $response = $this->get(route('walkthrough.voice.show', [
        'locale' => 'en',
        'text' => 'Hello Xiam cached clip check',
    ]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg');
});

test('edge tts voice controller serves runtime cached clips and rejects overly long text', function (): void {
    $enSynth = app(EdgeTtsSynthesizer::class);
    expect($enSynth->voiceForLocale('en'))->toBe('en-US-AndrewNeural')
        ->and($enSynth->voiceForLocale('fil'))->toBe('fil-PH-AngeloNeural');

    $text = 'Dynamic Xiam voice synthesis check for mobile devices.';
    $normalized = EdgeTtsSynthesizer::normalizeText($text);
    $hash = EdgeTtsSynthesizer::cacheKey('en', $normalized);
    $voice = app(EdgeTtsSynthesizer::class)->voiceForLocale('en');
    $voiceSlug = preg_replace('/[^A-Za-z0-9._-]+/', '-', $voice) ?: 'default';
    $cacheDir = storage_path("app/xiam-voice-cache/en/{$voiceSlug}");
    $cachedFile = "{$cacheDir}/{$hash}.mp3";
    File::ensureDirectoryExists($cacheDir);
    file_put_contents($cachedFile, str_repeat('ID3', 64));

    try {
        $this->get(route('walkthrough.voice.show', ['locale' => 'en-PH', 'text' => $text]))
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');

        $this->getJson(route('walkthrough.voice.show', [
            'locale' => 'en',
            'text' => str_repeat('a', EdgeTtsSynthesizer::MAX_TEXT_LENGTH + 5),
        ]))->assertStatus(422);
    } finally {
        @unlink($cachedFile);
    }
});

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Walkthrough;

use App\Http\Controllers\Controller;
use App\Walkthrough\Services\EdgeTtsSynthesizer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class WalkthroughVoiceController extends Controller
{
    public function show(Request $request, EdgeTtsSynthesizer $synthesizer): BinaryFileResponse|Response
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:'.EdgeTtsSynthesizer::MAX_TEXT_LENGTH],
            'locale' => ['nullable', 'string', 'max:16'],
        ]);

        $locale = (string) ($validated['locale'] ?? 'en');
        $audioPath = $synthesizer->synthesize((string) $validated['text'], $locale);

        if ($audioPath === null) {
            return response('', 503, [
                'Cache-Control' => 'no-store',
            ]);
        }

        return response()->file($audioPath, [
            'Content-Type' => 'audio/mpeg',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=604800, immutable',
        ]);
    }
}

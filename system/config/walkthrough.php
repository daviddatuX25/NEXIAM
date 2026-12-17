<?php

declare(strict_types=1);

return [
    'edge_tts_bin' => env('XIAM_EDGE_TTS_BIN'),
    'voice_id' => env('XIAM_VOICE_ID', 'en-US-AndrewNeural'),
    'voices' => [
        'en' => env('XIAM_VOICE_ID', 'en-US-AndrewNeural'),
        'fil' => env('XIAM_FIL_VOICE_ID', 'fil-PH-AngeloNeural'),
    ],
];

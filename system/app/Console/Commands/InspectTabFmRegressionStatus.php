<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Providers\TabFmRegressionClient;
use Illuminate\Console\Command;
use JsonException;

final class InspectTabFmRegressionStatus extends Command
{
    protected $signature = 'admission-support:regression-status';

    protected $description = 'Inspect the private TabPFN regression worker health without invoking prediction.';

    public function handle(TabFmRegressionClient $client): int
    {
        $status = $client->health();
        try {
            $this->line(json_encode($status, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        } catch (JsonException) {
            $this->line('{"status":"unavailable","ready":false,"reason":"status_unavailable","protocol":"tabfm-regression-matrix-v1","provenance":null}');

            return self::FAILURE;
        }

        return $status['ready'] ? self::SUCCESS : self::FAILURE;
    }
}

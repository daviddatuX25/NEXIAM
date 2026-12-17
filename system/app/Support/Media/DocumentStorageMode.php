<?php

namespace App\Support\Media;

use Illuminate\Support\Facades\DB;

final class DocumentStorageMode
{
    private const PRODUCTION_DATABASE = 'document_submission_demo';

    public static function isDedicatedProduction(): bool
    {
        if (! config('document_storage.enabled', false)
            || ! config('document_storage.production_enabled', false)
            || ! app()->environment('production')) {
            return false;
        }

        $connection = DB::connection();

        return $connection->getDriverName() === 'pgsql'
            && $connection->getDatabaseName() === self::PRODUCTION_DATABASE;
    }

    public static function allowsSyntheticSampleContent(): bool
    {
        return ! self::isDedicatedProduction();
    }

    public static function enabled(): bool
    {
        if (self::isDedicatedProduction()) {
            return true;
        }
        if (! config('document_storage.enabled', false)
            || ! config('document_storage.synthetic_development_enabled', false)
            || ! app()->environment(['local', 'testing'])) {
            return false;
        }

        $connection = DB::connection();

        return ($connection->getDriverName() === 'pgsql' && $connection->getDatabaseName() === 'document_submission')
            || ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:' && app()->environment('testing'));
    }
}

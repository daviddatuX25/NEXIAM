<?php

namespace App\Foundation\Support;

use App\Models\Foundation\Institution;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class HandoffSeedTarget
{
    private const string CONFIRMATION = 'preserve-edits-inactive-unpublished';

    public static function isRequested(): bool
    {
        $enabled = getenv('NEXIAM_HANDOFF_SEED_ENABLED');

        return $enabled !== false && $enabled !== '';
    }

    public static function assertVerified(): void
    {
        $connectionName = (string) config('database.default');
        $connectionConfig = 'database.connections.'.$connectionName;
        $database = config($connectionConfig.'.database');
        $host = config($connectionConfig.'.host');
        $port = (string) config($connectionConfig.'.port');
        $username = config($connectionConfig.'.username');

        if (getenv('NEXIAM_HANDOFF_SEED_ENABLED') !== '1'
            || ! app()->runningInConsole()
            || $connectionName !== 'pgsql'
            || ! app()->environment(['local', 'testing', 'production'])
            || ! is_string($database) || $database === ''
            || ! is_string($host) || $host === ''
            || $port === ''
            || ! is_string($username) || $username === ''
            || getenv('NEXIAM_HANDOFF_SEED_DATABASE') !== $database
            || getenv('NEXIAM_HANDOFF_SEED_HOST') !== $host
            || getenv('NEXIAM_HANDOFF_SEED_PORT') !== $port
            || getenv('NEXIAM_HANDOFF_SEED_USER') !== $username
            || getenv('DB_DATABASE') !== $database
            || getenv('NEXIAM_HANDOFF_SEED_CONFIRM') !== self::CONFIRMATION
            || ! self::isEmptyOverride(config($connectionConfig.'.url'))
            || ! in_array(getenv('DB_URL'), [false, ''], true)
            || ! self::isEmptyOverride(config($connectionConfig.'.read'))
            || ! self::isEmptyOverride(config($connectionConfig.'.write'))) {
            self::refuse();
        }

        try {
            $connection = DB::connection($connectionName);
            $resolved = $connection->getConfig();
            if (($resolved['database'] ?? null) !== $database
                || ($resolved['host'] ?? null) !== $host
                || (string) ($resolved['port'] ?? '') !== $port
                || ($resolved['username'] ?? null) !== $username
                || ! self::isEmptyOverride($resolved['url'] ?? null)
                || ! self::isEmptyOverride($resolved['read'] ?? null)
                || ! self::isEmptyOverride($resolved['write'] ?? null)) {
                self::refuse();
            }

            $pdo = $connection->getPdo();
            $identity = $pdo->query('select current_database() as database_name, current_user as database_user')
                ->fetch(\PDO::FETCH_OBJ);
        } catch (\Throwable $exception) {
            if ($exception instanceof RuntimeException && str_contains($exception->getMessage(), 'Handoff seed target refused:')) {
                throw $exception;
            }

            throw new RuntimeException('Verified handoff seed target could not establish its pinned PostgreSQL connection.', previous: $exception);
        }

        if ($connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== $database
            || $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || ($identity->database_name ?? null) !== $database
            || ($identity->database_user ?? null) !== $username) {
            self::refuse();
        }

        $institutionCode = getenv('NEXIAM_HANDOFF_SEED_INSTITUTION_CODE');
        $institutions = Institution::on($connectionName)->useWritePdo()->get(['code']);
        if (! is_string($institutionCode) || $institutionCode === '' || $institutions->count() !== 1
            || $institutions->sole()->code !== $institutionCode) {
            self::refuse();
        }
    }

    private static function isEmptyOverride(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    public static function institutionCode(): string
    {
        return (string) getenv('NEXIAM_HANDOFF_SEED_INSTITUTION_CODE');
    }

    private static function refuse(): never
    {
        throw new RuntimeException('Handoff seed target refused: exact explicit PostgreSQL pins, sole institution, confirmation, and console execution are required.');
    }
}

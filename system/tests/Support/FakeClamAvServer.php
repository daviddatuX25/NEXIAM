<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

final class FakeClamAvServer
{
    private function __construct(
        private readonly int $processId,
        public readonly int $port,
    ) {}

    public static function start(): self
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errorNumber, $errorMessage);
        if (! is_resource($server)) {
            throw new RuntimeException("Could not open synthetic ClamAV socket: {$errorMessage} ({$errorNumber}).");
        }

        $address = stream_socket_get_name($server, false);
        $port = is_string($address) ? (int) substr(strrchr($address, ':'), 1) : 0;
        if ($port < 1) {
            fclose($server);
            throw new RuntimeException('Could not determine synthetic ClamAV port.');
        }

        $processId = pcntl_fork();
        if ($processId === -1) {
            fclose($server);
            throw new RuntimeException('Could not fork synthetic ClamAV server.');
        }

        if ($processId === 0) {
            pcntl_signal(SIGTERM, SIG_DFL);
            self::serve($server);
            exit(0);
        }

        fclose($server);

        return new self($processId, $port);
    }

    public function stop(): void
    {
        if ($this->processId < 1) {
            return;
        }

        @posix_kill($this->processId, SIGTERM);
        pcntl_waitpid($this->processId, $status);
    }

    /** @param resource $server */
    private static function serve(mixed $server): never
    {
        while (true) {
            $connection = @stream_socket_accept($server, 1);
            if (! is_resource($connection)) {
                continue;
            }

            $command = stream_get_line($connection, 128, "\0");
            if ($command === 'zVERSION') {
                fwrite($connection, 'ClamAV 1.4.2/1/'.gmdate('D M j H:i:s Y')."\0");
            } elseif ($command === 'zINSTREAM') {
                while (true) {
                    $header = self::readExactly($connection, 4);
                    if ($header === null) {
                        break;
                    }
                    $length = unpack('Nlength', $header)['length'] ?? 0;
                    if ($length === 0) {
                        fwrite($connection, "stream: OK\0");

                        break;
                    }
                    if (self::readExactly($connection, (int) $length) === null) {
                        break;
                    }
                }
            }

            fclose($connection);
        }
    }

    /** @param resource $connection */
    private static function readExactly(mixed $connection, int $length): ?string
    {
        $bytes = '';
        while (strlen($bytes) < $length) {
            $chunk = fread($connection, $length - strlen($bytes));
            if (! is_string($chunk) || $chunk === '') {
                return null;
            }
            $bytes .= $chunk;
        }

        return $bytes;
    }
}

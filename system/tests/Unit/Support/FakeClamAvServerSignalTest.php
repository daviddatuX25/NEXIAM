<?php

declare(strict_types=1);

use Tests\Support\FakeClamAvServer;

test('the scanner fixture terminates after inheriting a nonterminating worker signal handler', function (): void {
    $probe = pcntl_fork();
    if ($probe === -1) {
        throw new RuntimeException('Could not start the private signal lifecycle probe.');
    }
    if ($probe === 0) {
        posix_setsid();
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, static function (): void {});
        $server = FakeClamAvServer::start();
        $socket = stream_socket_client('tcp://127.0.0.1:'.$server->port, $errorNumber, $errorMessage, 1);
        if (! is_resource($socket)) {
            exit(2);
        }
        stream_set_timeout($socket, 1);
        fwrite($socket, "zVERSION\0");
        $reply = stream_get_line($socket, 128, "\0");
        fclose($socket);
        if (! is_string($reply) || ! str_starts_with($reply, 'ClamAV ')) {
            exit(3);
        }
        $server->stop();
        exit(0);
    }

    $deadline = microtime(true) + 4;
    $finished = false;
    $status = 0;
    do {
        if (pcntl_waitpid($probe, $status, WNOHANG) === $probe) {
            $finished = true;
            break;
        }
        usleep(10000);
    } while (microtime(true) < $deadline);

    if (! $finished) {
        posix_kill(-$probe, SIGKILL);
        pcntl_waitpid($probe, $status);
    }
    expect($finished)->toBeTrue('The serving scanner child must stop instead of inheriting the worker quit flag.')
        ->and(pcntl_wifexited($status))->toBeTrue()
        ->and(pcntl_wexitstatus($status))->toBe(0);
});

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Communications;

use App\Communications\OfficeCoordination\Actions\MarkOfficeCoordinationRead;
use App\Communications\OfficeCoordination\Actions\ReopenOfficeCoordination;
use App\Communications\OfficeCoordination\Actions\ResolveOfficeCoordination;
use App\Communications\OfficeCoordination\Actions\SendOfficeCoordinationMessage;
use App\Communications\OfficeCoordination\Actions\StartOfficeCoordination;
use App\Communications\OfficeCoordination\Exceptions\OfficeCoordinationConflict;
use App\Communications\OfficeCoordination\Queries\OfficeCoordinationQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Communications\OfficeCoordination\ChangeOfficeCoordinationStateRequest;
use App\Http\Requests\Communications\OfficeCoordination\MarkOfficeCoordinationReadRequest;
use App\Http\Requests\Communications\OfficeCoordination\SendOfficeCoordinationMessageRequest;
use App\Http\Requests\Communications\OfficeCoordination\SnapshotOfficeCoordinationRequest;
use App\Http\Requests\Communications\OfficeCoordination\StoreOfficeCoordinationRequest;
use Illuminate\Http\JsonResponse;

final class OfficeCoordinationController extends Controller
{
    /** @return array{show_url: string, snapshot_url: string, send_url: string, read_url: string, resolve_url: string, reopen_url: string} */
    public static function urls(string $conversationId): array
    {
        return [
            'show_url' => route('communications.messages.index', ['group' => 'coordination', 'conversation_id' => $conversationId], false),
            'snapshot_url' => route('communications.coordination.snapshot', ['conversation' => $conversationId]),
            'send_url' => route('communications.coordination.send', ['conversation' => $conversationId]),
            'read_url' => route('communications.coordination.read', ['conversation' => $conversationId]),
            'resolve_url' => route('communications.coordination.resolve', ['conversation' => $conversationId]),
            'reopen_url' => route('communications.coordination.reopen', ['conversation' => $conversationId]),
        ];
    }

    public function store(StoreOfficeCoordinationRequest $request, StartOfficeCoordination $start): JsonResponse
    {
        $result = $this->handleCommand(fn (): array => $start->handle($request->user(), $request->command()));
        if ($result instanceof JsonResponse) {
            return $result;
        }

        $conversationId = (string) $result['conversation']->id;

        return response()->json([
            'conversation_id' => $conversationId,
            'urls' => self::urls($conversationId),
            'replayed' => $result['replayed'],
        ], $result['replayed'] ? 200 : 201)->header('Cache-Control', 'private, no-store');
    }

    public function snapshot(SnapshotOfficeCoordinationRequest $request, string $conversation, OfficeCoordinationQuery $query): JsonResponse
    {
        $validated = $request->validated();

        return $this->privateJson($query->snapshot(
            $request->user(),
            $conversation,
            (int) ($validated['per_page'] ?? 50),
            $validated['before_sequence'] ?? null,
            $validated['after_sequence'] ?? null,
        ));
    }

    public function send(SendOfficeCoordinationMessageRequest $request, string $conversation, SendOfficeCoordinationMessage $send): JsonResponse
    {
        $result = $this->handleCommand(fn (): array => $send->handle($request->user(), $conversation, $request->validated()));
        if ($result instanceof JsonResponse) {
            return $result;
        }

        return $this->privateJson([
            'message_id' => (string) $result['message']->getKey(),
            'sequence' => (string) $result['message']->sequence,
            'replayed' => $result['replayed'],
        ], $result['replayed'] ? 200 : 201);
    }

    public function read(MarkOfficeCoordinationReadRequest $request, string $conversation, MarkOfficeCoordinationRead $markRead): JsonResponse
    {
        $result = $this->handleCommand(fn (): array => $markRead->handle(
            $request->user(),
            $conversation,
            $request->validated('observed_sequence'),
            $request->validated('observation_token'),
        ));
        if ($result instanceof JsonResponse) {
            return $result;
        }

        return $this->privateJson($result);
    }

    public function resolve(ChangeOfficeCoordinationStateRequest $request, string $conversation, ResolveOfficeCoordination $resolve): JsonResponse
    {
        $result = $this->handleCommand(fn (): array => $resolve->handle($request->user(), $conversation, $request->validated()));
        if ($result instanceof JsonResponse) {
            return $result;
        }

        return $this->privateJson($result);
    }

    public function reopen(ChangeOfficeCoordinationStateRequest $request, string $conversation, ReopenOfficeCoordination $reopen): JsonResponse
    {
        $result = $this->handleCommand(fn (): array => $reopen->handle($request->user(), $conversation, $request->validated()));
        if ($result instanceof JsonResponse) {
            return $result;
        }

        return $this->privateJson($result);
    }

    /** @param array<string, mixed> $data */
    private function privateJson(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }

    /** @param callable(): array<string, mixed> $command
     * @return array<string, mixed>|JsonResponse
     */
    private function handleCommand(callable $command): array|JsonResponse
    {
        try {
            return $command();
        } catch (OfficeCoordinationConflict $exception) {
            return $this->privateJson(['message' => $exception->getMessage()], 409);
        }
    }
}

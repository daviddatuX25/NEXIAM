<?php

namespace App\Jobs\Printing;

use App\DocumentTemplate\MountSlotRegistry;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Printing\PrintJob;
use App\Models\Printing\PrintJobItem;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PrepareDocumentPrintJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public readonly PrintJob $printJob) {}

    public function handle(): void
    {
        $jobId = (int) $this->printJob->getKey();
        $job = PrintJob::query()->findOrFail($jobId);
        $pinnedInput = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
        $templateId = (int) ($pinnedInput['template_id'] ?? 0);
        abort_unless($templateId > 0, 409, 'The queued report template snapshot is missing.');
        $scope = array_diff_key($pinnedInput, array_flip([
            'template_id',
            'surface_key',
            'institution_id',
            'template_snapshot',
            'authorization_scope',
        ]));
        $workUnits = $this->materializeWorkUnits($job, $scope);
        $workUnitKeys = array_column($workUnits, 'item_key');
        abort_unless(count(array_unique($workUnitKeys)) === count($workUnitKeys), 409, 'The queued report work-unit keys are not unique.');

        if ($workUnits === []) {
            PrintJob::query()->whereKey($jobId)
                ->whereNotIn('status', [PrintJob::STATUS_READY, PrintJob::STATUS_FAILED])
                ->update(['status' => PrintJob::STATUS_FAILED, 'stage' => null]);

            return;
        }

        $prepared = DB::transaction(function () use ($jobId, $workUnits): array {
            $job = PrintJob::query()->lockForUpdate()->findOrFail($jobId);
            if (in_array($job->status, [PrintJob::STATUS_READY, PrintJob::STATUS_FAILED], true)) {
                return ['items' => [], 'dispatch' => false, 'assemble' => false, 'terminal' => true];
            }

            $existingItems = $job->items()->orderBy('item_index')->get();
            $itemsByKey = [];
            foreach ($existingItems as $item) {
                $key = (string) $item->item_key;
                abort_unless($key !== '' && ! array_key_exists($key, $itemsByKey), 409, 'The queued report item identity is ambiguous.');
                $itemsByKey[$key] = $item;
            }

            $expectedKeys = array_fill_keys(array_column($workUnits, 'item_key'), true);
            foreach ($itemsByKey as $key => $item) {
                abort_unless(isset($expectedKeys[$key]), 409, 'The queued report item set changed.');
            }

            $items = [];
            foreach ($workUnits as $index => $workUnit) {
                $item = $itemsByKey[$workUnit['item_key']] ?? null;
                if ($item !== null) {
                    $itemAttemptId = $item->admission_attempt_id === null ? null : (int) $item->admission_attempt_id;
                    abort_unless((string) $item->work_unit_type === $workUnit['work_unit_type']
                        && $itemAttemptId === $workUnit['admission_attempt_id']
                        && (int) $item->item_index === $index, 409, 'The queued report item identity changed.');
                } else {
                    $item = $job->items()->create([
                        'item_key' => $workUnit['item_key'],
                        'work_unit_type' => $workUnit['work_unit_type'],
                        'admission_attempt_id' => $workUnit['admission_attempt_id'],
                        'item_index' => $index,
                        'status' => PrintJobItem::STATUS_QUEUED,
                    ]);
                }
                $items[] = [$item, $workUnit['payload']];
            }

            abort_unless((int) $job->progress_done <= count($items), 409, 'The queued report progress exceeds its expected work units.');
            if ((int) $job->progress_total !== count($items)) {
                $job->progress_total = count($items);
            }
            if ($job->status === PrintJob::STATUS_QUEUED) {
                $job->status = PrintJob::STATUS_RENDERING;
                $job->stage = 'filling';
            }

            $hasFailedItem = collect($items)->contains(
                static fn (array $entry): bool => $entry[0]->status === PrintJobItem::STATUS_FAILED,
            );
            if ($hasFailedItem) {
                $job->status = PrintJob::STATUS_FAILED;
                $job->stage = null;
            }
            if ($job->isDirty()) {
                $job->save();
            }

            $pendingItems = array_values(array_filter($items, static function (array $entry): bool {
                $item = $entry[0];

                return $item->status === PrintJobItem::STATUS_QUEUED
                    || ($item->status === PrintJobItem::STATUS_FILLING && $item->claim_expires_at?->isPast());
            }));
            $allReady = count($items) === (int) $job->progress_total
                && ! collect($items)->contains(static fn (array $entry): bool => $entry[0]->status !== PrintJobItem::STATUS_READY);

            return [
                'items' => $pendingItems,
                'dispatch' => ! $hasFailedItem && $pendingItems !== [],
                'assemble' => ! $hasFailedItem && $pendingItems === [] && $allReady,
                'terminal' => false,
            ];
        });

        if ($prepared['terminal']) {
            return;
        }
        $printJobId = $jobId;
        if ($prepared['assemble']) {
            AssembleDocumentPrintJob::dispatch($printJobId);

            return;
        }
        if (! $prepared['dispatch']) {
            return;
        }

        $renderJobs = array_map(
            fn (array $entry): RenderDocumentPrintItem => new RenderDocumentPrintItem(
                $printJobId,
                (int) $entry[0]->getKey(),
                $templateId,
                $entry[1],
            ),
            $prepared['items'],
        );
        Bus::batch($renderJobs)
            ->then(fn () => AssembleDocumentPrintJob::dispatch($printJobId))
            ->catch(fn (Batch $batch, Throwable $exception) => PrintJob::query()
                ->whereKey($printJobId)
                ->where('status', '!=', PrintJob::STATUS_READY)
                ->update(['status' => PrintJob::STATUS_FAILED]))
            ->dispatch();
    }

    public function failed(Throwable $e): void
    {
        PrintJob::query()->whereKey($this->printJob->getKey())->update([
            'status' => PrintJob::STATUS_FAILED,
            'error_message' => $e->getMessage(),
        ]);
    }

    /** @param array<string,mixed> $scope @return list<array{item_key:string,work_unit_type:string,admission_attempt_id:?int,payload:array<string,mixed>}> */
    private function materializeWorkUnits(PrintJob $job, array $scope): array
    {
        $pinnedInput = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
        $snapshot = $pinnedInput['template_snapshot'] ?? null;
        if (is_array($snapshot) && is_array($snapshot['attributes'] ?? null)) {
            abort_unless((int) ($snapshot['template_id'] ?? 0) === (int) ($pinnedInput['template_id'] ?? 0),
                409,
                'The queued report template snapshot is invalid.');
            $grain = (string) ($snapshot['attributes']['grain'] ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM);
        } else {
            $grain = (string) ($job->scope_type ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM);
        }
        $workUnits = [];
        if ($grain === MountSlotRegistry::GRAIN_STUDENT) {
            $attemptIds = array_values(array_unique(array_filter(array_map('intval', (array) ($scope['attempt_ids'] ?? $scope['student_ids'] ?? [])))));
            $attempts = AdmissionAttempt::query()
                ->forWorkspace()
                ->whereIn('id', $attemptIds)
                ->orderBy('id')
                ->get(['id']);
            foreach ($attempts as $attempt) {
                $id = (int) $attempt->getKey();
                $workUnits[] = [
                    'item_key' => 'student:'.$id,
                    'work_unit_type' => 'student',
                    'admission_attempt_id' => $id,
                    'payload' => ['grain' => $grain, 'attempt_id' => $id],
                ];
            }

            return $workUnits;
        }

        if ($grain === MountSlotRegistry::GRAIN_SESSION) {
            $sessionKind = (string) ($scope['session_kind'] ?? 'exam');
            $sessionIds = array_values(array_unique(array_filter(array_map('intval', (array) ($scope['session_ids'] ?? (isset($scope['session_id']) ? [$scope['session_id']] : []))))));
            foreach ($sessionIds as $sessionId) {
                $candidateIds = array_values(array_unique(array_filter(array_map('intval', (array) ($scope['session_examinees'][$sessionId] ?? $scope['attempt_ids'] ?? [])))));
                $examinees = AdmissionAttempt::query()->forWorkspace();
                if ($sessionKind === 'consultation') {
                    $examinees->whereHas('consultationAssignments', static fn ($query) => $query
                        ->where('consultation_session_id', $sessionId)
                        ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED]));
                } else {
                    $examinees->whereHas('examAssignments', static fn ($query) => $query->where('exam_session_id', $sessionId));
                }
                if ($candidateIds !== []) {
                    $examinees->whereIn('id', $candidateIds);
                }
                $attemptIds = $examinees->orderBy('id')
                    ->pluck('id')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();
                $workUnits[] = [
                    'item_key' => 'session:'.$sessionId,
                    'work_unit_type' => 'session',
                    'admission_attempt_id' => null,
                    'payload' => ['grain' => $grain, 'session_id' => $sessionId, 'session_kind' => $sessionKind, 'attempt_ids' => $attemptIds],
                ];
            }

            return $workUnits;
        }

        $providedChunks = $scope['chunks'] ?? null;
        if (is_array($providedChunks) && $providedChunks !== []) {
            foreach (array_values($providedChunks) as $index => $chunk) {
                if (! is_array($chunk)) {
                    continue;
                }
                $key = (string) ($chunk['item_key'] ?? 'cycle_program:'.($chunk['program_code'] ?? ($chunk['cycle_id'] ?? $index)).':'.$index);
                $workUnits[] = [
                    'item_key' => $key,
                    'work_unit_type' => 'cycle_program',
                    'admission_attempt_id' => null,
                    'payload' => ['grain' => MountSlotRegistry::GRAIN_CYCLE_PROGRAM, ...$chunk],
                ];
            }

            return $workUnits;
        }

        $programCodes = array_values(array_unique(array_filter(array_map('strval', (array) ($scope['program_codes'] ?? [])))));
        if ($programCodes === [] && isset($scope['program_code'])) {
            $programCodes = [(string) $scope['program_code']];
        }
        if ($programCodes === []) {
            $programCodes = [''];
        }
        foreach ($programCodes as $programCode) {
            $cycleId = isset($scope['cycle_id']) ? (int) $scope['cycle_id'] : null;
            $workUnits[] = [
                'item_key' => 'cycle_program:'.($cycleId ?? 'all').':'.($programCode !== '' ? $programCode : 'all'),
                'work_unit_type' => 'cycle_program',
                'admission_attempt_id' => null,
                'payload' => [
                    'grain' => MountSlotRegistry::GRAIN_CYCLE_PROGRAM,
                    'cycle_id' => $cycleId,
                    'program_code' => $programCode !== '' ? $programCode : null,
                    'department_code' => $scope['department_code'] ?? null,
                ],
            ];
        }

        return $workUnits;
    }
}

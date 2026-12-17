<?php

namespace App\Jobs\Printing;

use App\Models\Printing\PrintJob;
use App\Models\Printing\PrintJobItem;
use App\ResultSheet\Rendering\PdfMerger;
use App\Support\SensitiveAssetStore;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class AssembleDocumentPrintJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Post-visibility buffer for the item lease, render retries, and an assembly attempt. */
    private const POST_VISIBILITY_RETRY_BUFFER_SECONDS = 1800;

    public int $tries = 0;

    public int $timeout = 240;

    /** @var list<int> */
    public array $backoff = [10];

    private readonly DateTimeImmutable $retryDeadline;

    public function __construct(public readonly int $printJobId)
    {
        $connection = (string) config('queue.default', 'database');
        $retryAfter = max(0, (int) config('queue.connections.'.$connection.'.retry_after', 90));
        $this->retryDeadline = new DateTimeImmutable('@'.(now()->timestamp + $retryAfter + self::POST_VISIBILITY_RETRY_BUFFER_SECONDS));
    }

    public function retryUntil(): DateTimeInterface
    {
        return $this->retryDeadline;
    }

    public function handle(PdfMerger $merger, SensitiveAssetStore $assetStore): void
    {
        $job = PrintJob::query()->findOrFail($this->printJobId);
        if (in_array($job->status, [PrintJob::STATUS_READY, PrintJob::STATUS_FAILED], true)) {
            return;
        }

        $items = $job->items()->orderBy('item_index')->get();
        $pinnedInput = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];

        $failedItem = $items->firstWhere('status', PrintJobItem::STATUS_FAILED);
        if ($failedItem !== null) {
            PrintJob::query()->whereKey($job->getKey())
                ->where('status', '!=', PrintJob::STATUS_READY)
                ->update([
                    'status' => PrintJob::STATUS_FAILED,
                    'stage' => null,
                    'safe_error' => $failedItem->safe_error ?? $job->safe_error,
                ]);

            return;
        }
        if ($items->isEmpty()) {
            PrintJob::query()->whereKey($job->getKey())
                ->where('status', '!=', PrintJob::STATUS_READY)
                ->update(['status' => PrintJob::STATUS_FAILED, 'stage' => null]);

            return;
        }
        if ($items->count() !== (int) $job->progress_total) {
            PrintJob::query()->whereKey($job->getKey())
                ->where('status', '!=', PrintJob::STATUS_READY)
                ->update(['status' => PrintJob::STATUS_FAILED, 'stage' => null]);

            return;
        }
        if ($items->contains(static fn (PrintJobItem $item): bool => $item->status !== PrintJobItem::STATUS_READY)) {
            $this->release(10);

            return;
        }
        PrintJob::query()->whereKey($job->getKey())
            ->whereIn('status', [PrintJob::STATUS_QUEUED, PrintJob::STATUS_RENDERING])
            ->update(['stage' => 'assembling']);

        $chunks = [];
        $manifestItems = [];
        foreach ($items as $item) {
            $path = (string) $item->file_path;
            if ($path === '' || ! is_string($item->file_checksum) || $item->file_checksum === '') {
                PrintJob::query()->whereKey($job->getKey())
                    ->where('status', '!=', PrintJob::STATUS_READY)
                    ->update(['status' => PrintJob::STATUS_FAILED, 'stage' => null]);

                return;
            }
            $bytes = $assetStore->read($path, (string) $item->file_checksum);
            $sha256 = hash('sha256', $bytes);
            $chunks[] = $bytes;
            $manifestItems[] = [
                'item_id' => (int) $item->getKey(),
                'item_key' => (string) $item->item_key,
                'work_unit_type' => (string) $item->work_unit_type,
                'checksum' => (string) $item->file_checksum,
                'sha256' => $sha256,
            ];
        }

        $storedPath = null;
        try {
            $pdf = $merger->merge($chunks);
            if ($pdf === '') {
                throw new RuntimeException('document_assembly_empty');
            }
            $sha256 = hash('sha256', $pdf);
            $path = 'print-artifacts/'.$this->printJobId.'_'.$sha256.'.pdf';
            $storedPath = $assetStore->store($pdf, $path);
            $checksum = $assetStore->hmac($pdf);
            $filenameManifest = [];
            if (is_string($pinnedInput['download_filename'] ?? null)) {
                $filenameManifest = [
                    'download_filename_template' => $pinnedInput['download_filename_template'] ?? null,
                    'download_filename' => $pinnedInput['download_filename'],
                ];
            }
            $manifest = [
                'artifact_type' => 'office_document',
                'item_count' => count($manifestItems),
                'items' => $manifestItems,
                'checksum' => $checksum,
                'sha256' => $sha256,
                'file_path' => $storedPath,
                ...$filenameManifest,
            ];
            $settled = DB::transaction(function () use ($job, $checksum, $storedPath, $manifest): bool {
                $locked = PrintJob::query()->lockForUpdate()->findOrFail($job->getKey());
                if ($locked->status === PrintJob::STATUS_READY) {
                    return false;
                }
                $currentItems = $locked->items();
                if ($currentItems->count() !== (int) $locked->progress_total
                    || $currentItems->where('status', '!=', PrintJobItem::STATUS_READY)->exists()) {
                    throw new RuntimeException('document_items_not_settled');
                }
                $locked->update([
                    'status' => PrintJob::STATUS_READY,
                    'stage' => null,
                    'file_path' => $storedPath,
                    'file_checksum' => $checksum,
                    'output_manifest' => $manifest,
                    'completed_at' => now(),
                    'safe_error' => null,
                ]);

                return true;
            });
            if (! $settled) {
                return;
            }
            foreach ($items as $item) {
                $assetStore->delete((string) $item->file_path);
            }
        } catch (Throwable $exception) {
            if (PrintJob::query()->whereKey($this->printJobId)->where('status', PrintJob::STATUS_READY)->exists()) {
                return;
            }
            if ($storedPath !== null) {
                $assetStore->delete($storedPath);
            }
            PrintJob::query()->whereKey($this->printJobId)
                ->where('status', '!=', PrintJob::STATUS_READY)
                ->update(['status' => PrintJob::STATUS_FAILED, 'stage' => null]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        PrintJob::query()->whereKey($this->printJobId)
            ->where('status', '!=', PrintJob::STATUS_READY)
            ->update([
                'status' => PrintJob::STATUS_FAILED,
                'stage' => null,
            ]);
    }
}

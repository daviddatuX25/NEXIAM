<?php

namespace App\Console\Commands;

use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Support\Media\DocumentStorageMode;
use App\Support\Media\ManagedAssetStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('documents:maintain {--limit=50 : Maximum expired drafts and reservations to inspect}')]
#[Description('Maintain only the isolated synthetic document upload lifecycle')]
class MaintainAdmissionDocuments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AdmissionDocumentWorkflow $workflow, ManagedAssetStore $assets): int
    {
        if (! DocumentStorageMode::enabled()) {
            $this->error('Document maintenance is restricted to the approved synthetic runtime.');

            return self::FAILURE;
        }
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100],
        ]);
        if ($limit === false) {
            $this->error('The limit must be between 1 and 100.');

            return self::INVALID;
        }

        $this->line(json_encode([
            'reservations' => $assets->expireReservations($limit),
            'drafts' => $workflow->expireAbandonedDrafts($limit),
            'reconciliation' => $assets->reconcile($limit),
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}

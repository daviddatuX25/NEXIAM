<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_document_photo_preview_receipts', function (Blueprint $table): void {
            $table->foreignId('purpose_acceptance_receipt_id')
                ->nullable()
                ->constrained('admission_photo_purpose_acceptance_receipts')
                ->restrictOnDelete();
            $table->char('purpose_acceptance_fingerprint', 64)->nullable();
            $table->dropUnique('photo_preview_stage_policy_checksum_unique');
            $table->dropUnique('photo_preview_submission_policy_checksum_unique');
            $table->unique(
                ['stage_receipt_id', 'preview_checksum', 'policy_id', 'policy_revision', 'purpose_acceptance_receipt_id'],
                'photo_preview_stage_acceptance_unique',
            );
            $table->unique(
                ['submission_revision_id', 'preview_checksum', 'policy_id', 'policy_revision', 'purpose_acceptance_receipt_id'],
                'photo_preview_submission_acceptance_unique',
            );
        });

        Schema::table('admission_document_photo_selection_receipts', function (Blueprint $table): void {
            $table->foreignId('purpose_acceptance_receipt_id')
                ->nullable()
                ->constrained('admission_photo_purpose_acceptance_receipts')
                ->restrictOnDelete();
            $table->char('purpose_acceptance_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        throw new LogicException('Purpose-pinned photo previews and choices cannot be rolled back without invalidating immutable acceptance provenance.');
    }
};

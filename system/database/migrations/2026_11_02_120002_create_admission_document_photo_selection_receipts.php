<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_document_photo_selection_receipts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('operation_id');
            $table->string('source_kind', 16);
            $table->foreignUuid('draft_id')->nullable()->constrained('admission_document_drafts')->restrictOnDelete();
            $table->foreignId('admission_attempt_id')->nullable()->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('stage_receipt_id')->nullable()->constrained('admission_document_stage_receipts')->restrictOnDelete();
            $table->foreignId('submission_revision_id')->nullable()->constrained('admission_document_submission_revisions')->restrictOnDelete();
            $table->foreignId('preview_receipt_id')->nullable()->constrained('admission_document_photo_preview_receipts')->restrictOnDelete();
            $table->char('session_binding_hash', 64)->nullable();
            $table->foreignId('policy_id')->constrained('intake_requirement_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_revision');
            $table->uuid('managed_asset_id')->nullable();
            $table->uuid('managed_asset_revision_id')->nullable();
            $table->char('source_checksum', 64)->nullable();
            $table->boolean('selected');
            $table->char('selection_fingerprint', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['source_kind', 'operation_id'], 'photo_selection_operation_unique');
            $table->index(['admission_attempt_id', 'created_at'], 'photo_selection_attempt_history_index');
            $table->index(['draft_id', 'created_at'], 'photo_selection_draft_history_index');
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'photo_selection_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])->on('managed_asset_revisions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_document_photo_selection_receipts');
    }
};

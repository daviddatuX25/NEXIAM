<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_document_photo_preview_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stage_receipt_id')->nullable()->constrained('admission_document_stage_receipts')->restrictOnDelete();
            $table->foreignUuid('draft_id')->nullable()->constrained('admission_document_drafts')->restrictOnDelete();
            $table->foreignId('admission_attempt_id')->nullable()->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('submission_revision_id')->nullable()->constrained('admission_document_submission_revisions')->restrictOnDelete();
            $table->char('session_binding_hash', 64)->nullable();
            $table->foreignId('policy_id')->constrained('intake_requirement_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_revision');
            $table->uuid('managed_asset_id');
            $table->uuid('managed_asset_revision_id');
            $table->char('source_checksum', 64);
            $table->char('preview_checksum', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['stage_receipt_id', 'preview_checksum', 'policy_id', 'policy_revision'], 'photo_preview_stage_policy_checksum_unique');
            $table->unique(['submission_revision_id', 'preview_checksum', 'policy_id', 'policy_revision'], 'photo_preview_submission_policy_checksum_unique');
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'photo_preview_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])->on('managed_asset_revisions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_document_photo_preview_receipts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_photo_purpose_acceptance_receipts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('operation_id');
            $table->string('source_kind', 16);
            $table->foreignUuid('draft_id')->nullable()->constrained('admission_document_drafts')->restrictOnDelete();
            $table->foreignId('admission_attempt_id')->nullable()->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('accepted_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->char('session_binding_hash', 64)->nullable();
            $table->foreignId('public_policy_id')->constrained('public_policies')->restrictOnDelete();
            $table->foreignId('public_policy_revision_id')->constrained('public_policy_revisions')->restrictOnDelete();
            $table->unsignedInteger('public_policy_revision');
            $table->char('public_policy_digest', 64);
            $table->unsignedSmallInteger('photo_purpose_version');
            $table->char('acceptance_fingerprint', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['source_kind', 'operation_id'], 'photo_purpose_operation_unique');
            $table->index(['admission_attempt_id', 'created_at'], 'photo_purpose_attempt_history_index');
            $table->index(['draft_id', 'created_at'], 'photo_purpose_draft_history_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_photo_purpose_acceptance_receipts');
    }
};

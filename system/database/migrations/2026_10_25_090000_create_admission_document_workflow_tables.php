<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_attempt_requirement_sets', function (Blueprint $table): void {
            $table->unique(['admission_attempt_id', 'id'], 'admission_requirement_sets_attempt_id_unique');
        });

        Schema::table('admission_attempt_requirement_items', function (Blueprint $table): void {
            $table->unique(['requirement_set_id', 'id'], 'admission_requirement_items_set_id_unique');
            $table->unique(['requirement_set_id', 'id', 'intake_requirement_id'], 'admission_requirement_item_owner_unique');
        });

        Schema::table('intake_requirement_policies', function (Blueprint $table): void {
            $table->unique(['intake_requirement_id', 'id'], 'intake_requirement_policies_requirement_id_unique');
        });
        Schema::table('managed_asset_revisions', function (Blueprint $table): void {
            $table->unique(['asset_id', 'revision_id'], 'managed_asset_identity_revision_unique');
        });

        Schema::create('intake_requirement_sample_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->unsignedBigInteger('predecessor_revision_id')->nullable();
            $table->uuid('managed_asset_id');
            $table->uuid('managed_asset_revision_id');
            $table->string('processor', 120);
            $table->string('processor_signature', 160);
            $table->string('caption', 160);
            $table->string('content_attestation', 24);
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['intake_requirement_id', 'revision'], 'requirement_sample_revision_unique');
            $table->unique(['intake_requirement_id', 'id'], 'requirement_sample_owner_id_unique');
            $table->index(['intake_requirement_id', 'created_at']);
            $table->foreign(['intake_requirement_id', 'predecessor_revision_id'], 'requirement_sample_predecessor_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_sample_revisions')
                ->restrictOnDelete();
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'requirement_sample_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });
        Schema::create('intake_requirement_sample_preview_derivatives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sample_revision_id')->constrained('intake_requirement_sample_revisions')->restrictOnDelete();
            $table->unsignedSmallInteger('page');
            $table->unsignedSmallInteger('source_page');
            $table->uuid('managed_asset_id');
            $table->uuid('managed_asset_revision_id');
            $table->string('processor', 120)->nullable();
            $table->string('processor_signature', 160)->nullable();
            $table->string('mime', 128);
            $table->unsignedBigInteger('byte_size');
            $table->char('checksum', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['sample_revision_id', 'page'], 'sample_preview_page_unique');
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'sample_preview_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::table('intake_requirement_policies', function (Blueprint $table): void {
            $table->foreign(['intake_requirement_id', 'sample_revision_id'], 'intake_requirement_policy_sample_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_sample_revisions')
                ->restrictOnDelete();
        });

        Schema::create('intake_requirement_sample_command_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->string('action', 16);
            $table->unsignedBigInteger('policy_revision_id')->nullable();
            $table->unsignedBigInteger('sample_revision_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['intake_requirement_id', 'actor_user_id', 'idempotency_key'], 'requirement_sample_command_key_unique');
            $table->foreign(['intake_requirement_id', 'policy_revision_id'], 'requirement_sample_receipt_policy_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_policies')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'sample_revision_id'], 'requirement_sample_receipt_sample_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_sample_revisions')
                ->restrictOnDelete();
        });

        Schema::create('admission_document_drafts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('institution_id')->constrained('institutions')->restrictOnDelete();
            $table->foreignId('academic_cycle_id')->constrained('academic_cycles')->restrictOnDelete();
            $table->char('session_binding_hash', 64);
            $table->unsignedBigInteger('generation')->default(1);
            $table->foreignId('privacy_policy_id')->constrained('public_policies')->restrictOnDelete();
            $table->foreignId('privacy_policy_revision_id')->constrained('public_policy_revisions')->restrictOnDelete();
            $table->char('privacy_policy_digest', 64);
            $table->json('requirement_policy_snapshot');
            $table->string('status', 16)->default('open');
            $table->unsignedSmallInteger('selected_file_count')->default(0);
            $table->unsignedBigInteger('selected_byte_size')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('idle_expires_at');
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'academic_cycle_id', 'status', 'expires_at'], 'document_draft_context_expiry_idx');
            $table->index(['session_binding_hash', 'status', 'idle_expires_at'], 'document_draft_session_expiry_idx');
        });
        Schema::create('admission_document_session_upload_locks', function (Blueprint $table): void {
            $table->char('session_binding_hash', 64)->primary();
            $table->unsignedBigInteger('generation')->default(0);
            $table->timestamps();
        });


        Schema::create('admission_document_stage_receipts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('handle')->unique();
            $table->foreignUuid('draft_id')->constrained('admission_document_drafts')->restrictOnDelete();
            $table->uuid('operation_id');
            $table->char('request_hash', 64);
            $table->char('metadata_hash', 64);
            $table->unsignedBigInteger('draft_generation');
            $table->unsignedBigInteger('reservation_generation')->default(1);
            $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->restrictOnDelete();
            $table->foreignId('policy_id')->constrained('intake_requirement_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_revision');
            $table->unsignedBigInteger('sample_revision_id')->nullable();
            $table->unsignedBigInteger('requested_size');
            $table->uuid('managed_asset_id')->nullable();
            $table->uuid('managed_asset_revision_id')->nullable();
            $table->string('asset_state', 32)->nullable();
            $table->string('mime', 128)->nullable();
            $table->unsignedBigInteger('byte_size')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->string('processor_signature', 160)->nullable();
            $table->string('processor', 120)->nullable();
            $table->string('applicant_type', 32);
            $table->text('typed_facts_encrypted');
            $table->json('preview_derivatives')->nullable();
            $table->string('status', 24)->default('staging');
            $table->boolean('is_selected')->default(false);
            $table->boolean('stream_active')->default(false);
            $table->timestamp('stream_lease_until')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['draft_id', 'operation_id'], 'document_stage_operation_unique');
            $table->index(['draft_id', 'status', 'expires_at'], 'document_stage_draft_status_idx');
            $table->index(['draft_id', 'intake_requirement_id', 'is_selected', 'status'], 'document_stage_selection_idx');
            $table->index(['stream_active', 'stream_lease_until'], 'document_stage_active_stream_idx');
            $table->foreign(['intake_requirement_id', 'policy_id'], 'document_stage_policy_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_policies')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'sample_revision_id'], 'document_stage_sample_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_sample_revisions')
                ->restrictOnDelete();
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'document_stage_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });
        Schema::create('admission_document_portal_stage_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('requirement_set_id')->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->foreignId('requirement_item_id')->constrained('admission_attempt_requirement_items')->restrictOnDelete();
            $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->restrictOnDelete();
            $table->foreignId('policy_id')->constrained('intake_requirement_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_revision');
            $table->unsignedBigInteger('sample_revision_id')->nullable();
            $table->uuid('operation_id');
            $table->char('request_hash', 64);
            $table->uuid('managed_asset_id');
            $table->uuid('managed_asset_revision_id');
            $table->string('processor', 120);
            $table->string('processor_signature', 160)->nullable();
            $table->string('asset_state', 32);
            $table->string('mime', 128);
            $table->unsignedBigInteger('byte_size');
            $table->char('checksum', 64);
            $table->json('preview_derivatives')->nullable();
            $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->default('processing');
            $table->unsignedBigInteger('result_attempt_version')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['admission_attempt_id', 'operation_id'], 'document_portal_stage_operation_unique');
            $table->foreign(['admission_attempt_id', 'requirement_set_id'], 'document_portal_stage_attempt_set_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id'], 'document_portal_stage_set_item_fk')
                ->references(['requirement_set_id', 'id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id', 'intake_requirement_id'], 'document_portal_stage_item_requirement_fk')
                ->references(['requirement_set_id', 'id', 'intake_requirement_id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'policy_id'], 'document_portal_stage_policy_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_policies')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'sample_revision_id'], 'document_portal_stage_sample_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_sample_revisions')
                ->restrictOnDelete();
            $table->unique(['admission_attempt_id', 'id'], 'document_portal_stage_attempt_id_unique');
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'document_portal_stage_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });
        Schema::create('admission_document_application_operation_claims', function (Blueprint $table): void {
            $table->id();
            $table->char('session_binding_hash', 64);
            $table->uuid('app_operation_id');
            $table->char('request_hash', 64);
            $table->foreignUuid('draft_id')->nullable()->constrained('admission_document_drafts')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['session_binding_hash', 'app_operation_id'], 'document_application_claim_identity_unique');
        });

        Schema::create('admission_document_application_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('draft_id')->constrained('admission_document_drafts')->restrictOnDelete();
            $table->uuid('app_operation_id');
            $table->char('request_hash', 64);
            $table->char('session_binding_hash', 64);
            $table->text('selected_handles_encrypted')->nullable();
            $table->foreignId('admission_attempt_id')->nullable()->constrained('admission_attempts')->restrictOnDelete();
            $table->json('file_outcomes')->nullable();
            $table->string('status', 16)->default('claimed');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('committed_at')->nullable();

            $table->unique(['draft_id', 'app_operation_id'], 'document_application_operation_unique');
            $table->unique(['session_binding_hash', 'app_operation_id'], 'document_application_session_operation_unique');

            $table->index(['admission_attempt_id', 'created_at'], 'document_application_attempt_idx');
        });

        Schema::create('admission_attempt_requirement_item_provenance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('requirement_set_id')->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->foreignId('requirement_item_id')->constrained('admission_attempt_requirement_items')->restrictOnDelete();
            $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->restrictOnDelete();
            $table->foreignId('policy_id')->constrained('intake_requirement_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_revision');
            $table->string('applicability', 24);
            $table->string('applicant_track', 32);
            $table->unsignedBigInteger('source_attempt_version');
            $table->text('conditions_encrypted');
            $table->text('referenced_facts_encrypted');
            $table->text('correction_provenance_encrypted')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique('requirement_item_id', 'document_item_provenance_unique');
            $table->foreign(['admission_attempt_id', 'requirement_set_id'], 'document_provenance_attempt_set_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id'], 'document_provenance_set_item_fk')
                ->references(['requirement_set_id', 'id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id', 'intake_requirement_id'], 'document_provenance_item_requirement_fk')
                ->references(['requirement_set_id', 'id', 'intake_requirement_id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'policy_id'], 'document_provenance_policy_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_policies')
                ->restrictOnDelete();
        });
        Schema::create('admission_attempt_requirement_set_transitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('predecessor_set_id')->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->foreignId('successor_set_id')->nullable()->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->string('status', 16);
            $table->text('changed_fact_keys_encrypted');
            $table->unsignedBigInteger('source_attempt_version');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['predecessor_set_id', 'status'], 'requirement_set_transition_status_unique');
            $table->foreign(['admission_attempt_id', 'predecessor_set_id'], 'requirement_transition_attempt_predecessor_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
            $table->foreign(['admission_attempt_id', 'successor_set_id'], 'requirement_transition_attempt_successor_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
        });

        Schema::create('admission_document_submission_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('requirement_set_id')->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->foreignId('requirement_item_id')->constrained('admission_attempt_requirement_items')->restrictOnDelete();
            $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->restrictOnDelete();
            $table->foreignId('policy_id')->constrained('intake_requirement_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_revision');
            $table->unsignedBigInteger('sample_revision_id')->nullable();
            $table->foreignId('stage_receipt_id')->nullable()->constrained('admission_document_stage_receipts')->restrictOnDelete();
            $table->foreignId('portal_stage_receipt_id')->nullable()->constrained('admission_document_portal_stage_receipts')->restrictOnDelete();
            $table->uuid('managed_asset_id');
            $table->uuid('managed_asset_revision_id');
            $table->unsignedInteger('revision');
            $table->unsignedBigInteger('predecessor_revision_id')->nullable();
            $table->string('state', 32);
            $table->string('mime', 128);
            $table->unsignedBigInteger('byte_size');
            $table->char('checksum', 64);
            $table->string('processor_signature', 160)->nullable();
            $table->string('processor', 120)->nullable();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'revision'], 'document_submission_revision_unique');
            $table->unique(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'id'], 'document_submission_identity_unique');
            $table->index(['admission_attempt_id', 'requirement_item_id', 'created_at'], 'document_submission_history_idx');
            $table->foreign(['admission_attempt_id', 'requirement_set_id'], 'document_submission_attempt_set_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id'], 'document_submission_set_item_fk')
                ->references(['requirement_set_id', 'id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id', 'intake_requirement_id'], 'document_submission_item_requirement_fk')
                ->references(['requirement_set_id', 'id', 'intake_requirement_id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'policy_id'], 'document_submission_policy_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_policies')
                ->restrictOnDelete();
            $table->foreign(['intake_requirement_id', 'sample_revision_id'], 'document_submission_sample_owner_fk')
                ->references(['intake_requirement_id', 'id'])
                ->on('intake_requirement_sample_revisions')
                ->restrictOnDelete();
            $table->foreign(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'predecessor_revision_id'], 'document_submission_predecessor_fk')
                ->references(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'id'])
                ->on('admission_document_submission_revisions')
                ->restrictOnDelete();
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'document_submission_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
            $table->foreign(['admission_attempt_id', 'portal_stage_receipt_id'], 'document_submission_portal_stage_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_document_portal_stage_receipts')
                ->restrictOnDelete();
        });
        Schema::create('admission_document_submission_preview_derivatives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_revision_id')->constrained('admission_document_submission_revisions')->restrictOnDelete();
            $table->unsignedSmallInteger('page');
            $table->unsignedSmallInteger('source_page');
            $table->uuid('managed_asset_id');
            $table->uuid('managed_asset_revision_id');
            $table->string('processor', 120)->nullable();
            $table->string('processor_signature', 160)->nullable();
            $table->string('mime', 128);
            $table->unsignedBigInteger('byte_size');
            $table->char('checksum', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['submission_revision_id', 'page'], 'submission_preview_page_unique');
            $table->foreign(['managed_asset_id', 'managed_asset_revision_id'], 'submission_preview_managed_asset_fk')
                ->references(['asset_id', 'revision_id'])
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('admission_document_submission_heads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('requirement_set_id')->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->foreignId('requirement_item_id')->constrained('admission_attempt_requirement_items')->restrictOnDelete();
            $table->unsignedBigInteger('current_revision_id');
            $table->unsignedInteger('version')->default(1);

            $table->unique(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id'], 'document_submission_head_item_unique');
            $table->foreign(['admission_attempt_id', 'requirement_set_id'], 'document_submission_head_attempt_set_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id'], 'document_submission_head_set_item_fk')
                ->references(['requirement_set_id', 'id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'current_revision_id'], 'document_submission_head_current_fk')
                ->references(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'id'])
                ->on('admission_document_submission_revisions')
                ->restrictOnDelete();
        });

        Schema::create('admission_document_copy_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('requirement_set_id')->constrained('admission_attempt_requirement_sets')->restrictOnDelete();
            $table->foreignId('requirement_item_id')->constrained('admission_attempt_requirement_items')->restrictOnDelete();
            $table->unsignedBigInteger('submission_revision_id');
            $table->unsignedBigInteger('predecessor_review_id')->nullable();
            $table->foreignId('reviewed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('outcome', 24);
            $table->text('applicant_instruction')->nullable();
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['admission_attempt_id', 'reviewed_by_user_id', 'idempotency_key'], 'document_review_idempotency_unique');
            $table->unique(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'submission_revision_id', 'id'], 'document_review_identity_unique');
            $table->index(['admission_attempt_id', 'requirement_item_id', 'submission_revision_id', 'created_at'], 'document_review_history_idx');
            $table->foreign(['admission_attempt_id', 'requirement_set_id'], 'document_review_attempt_set_fk')
                ->references(['admission_attempt_id', 'id'])
                ->on('admission_attempt_requirement_sets')
                ->restrictOnDelete();
            $table->foreign(['requirement_set_id', 'requirement_item_id'], 'document_review_set_item_fk')
                ->references(['requirement_set_id', 'id'])
                ->on('admission_attempt_requirement_items')
                ->restrictOnDelete();
            $table->foreign(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'submission_revision_id'], 'document_review_submission_fk')
                ->references(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'id'])
                ->on('admission_document_submission_revisions')
                ->restrictOnDelete();
            $table->foreign(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'submission_revision_id', 'predecessor_review_id'], 'document_review_predecessor_fk')
                ->references(['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'submission_revision_id', 'id'])
                ->on('admission_document_copy_reviews')
                ->restrictOnDelete();
        });
        $this->installAppendOnlyGuards();
    }

    private function installAppendOnlyGuards(): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $prefix = $connection->getTablePrefix();
        $tables = [
            'intake_requirement_sample_revisions',
            'intake_requirement_sample_preview_derivatives',
            'intake_requirement_sample_command_receipts',
            'admission_attempt_requirement_item_provenance',
            'admission_attempt_requirement_set_transitions',
            'admission_document_submission_revisions',
            'admission_document_submission_preview_derivatives',
            'admission_document_copy_reviews',
        ];

        if ($driver === 'pgsql') {
            $connection->unprepared('CREATE OR REPLACE FUNCTION admission_document_reject_immutable_mutation() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION \'document_evidence_immutable\'; END; $$;');
        } elseif ($driver !== 'sqlite') {
            throw new \RuntimeException('Document evidence immutability guards require PostgreSQL or SQLite.');
        }

        foreach ($tables as $table) {
            $qualifiedTable = $prefix.$table;
            $triggerBase = 'doc_immutable_'.substr(hash('sha256', $table), 0, 12);
            if ($driver === 'pgsql') {
                $connection->unprepared(sprintf(
                    'CREATE TRIGGER "%s_update" BEFORE UPDATE ON "%s" FOR EACH ROW EXECUTE FUNCTION admission_document_reject_immutable_mutation();',
                    $triggerBase,
                    $qualifiedTable,
                ));
                $connection->unprepared(sprintf(
                    'CREATE TRIGGER "%s_delete" BEFORE DELETE ON "%s" FOR EACH ROW EXECUTE FUNCTION admission_document_reject_immutable_mutation();',
                    $triggerBase,
                    $qualifiedTable,
                ));
            } else {
                $connection->unprepared(sprintf(
                    'CREATE TRIGGER IF NOT EXISTS "%s_update" BEFORE UPDATE ON "%s" BEGIN SELECT RAISE(ABORT, \'document_evidence_immutable\'); END;',
                    $triggerBase,
                    $qualifiedTable,
                ));
                $connection->unprepared(sprintf(
                    'CREATE TRIGGER IF NOT EXISTS "%s_delete" BEFORE DELETE ON "%s" BEGIN SELECT RAISE(ABORT, \'document_evidence_immutable\'); END;',
                    $triggerBase,
                    $qualifiedTable,
                ));
            }
        }

        if ($driver === 'pgsql') {
            $connection->unprepared('CREATE OR REPLACE FUNCTION admission_document_guard_committed_receipt() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN IF OLD.status = \'committed\' THEN RAISE EXCEPTION \'committed_application_receipt_immutable\'; END IF; IF TG_OP = \'DELETE\' THEN RETURN OLD; END IF; RETURN NEW; END; $$;');
            $connection->unprepared('CREATE TRIGGER admission_document_receipt_update BEFORE UPDATE OR DELETE ON "'.$prefix.'admission_document_application_receipts" FOR EACH ROW EXECUTE FUNCTION admission_document_guard_committed_receipt();');
        } else {
            $connection->unprepared('CREATE TRIGGER IF NOT EXISTS admission_document_receipt_update BEFORE UPDATE ON "'.$prefix.'admission_document_application_receipts" WHEN OLD.status = \'committed\' BEGIN SELECT RAISE(ABORT, \'committed_application_receipt_immutable\'); END;');
            $connection->unprepared('CREATE TRIGGER IF NOT EXISTS admission_document_receipt_delete BEFORE DELETE ON "'.$prefix.'admission_document_application_receipts" BEGIN SELECT RAISE(ABORT, \'application_receipt_retained\'); END;');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Document evidence and its receipts are retained; disable new ingress for rollback instead of deleting workflow records.');
    }
};

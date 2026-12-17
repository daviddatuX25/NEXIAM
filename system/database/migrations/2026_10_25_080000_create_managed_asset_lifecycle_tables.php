<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('managed_asset_revisions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('asset_id');
            $table->uuid('revision_id')->unique();
            $table->string('family', 32);
            $table->string('office_key', 80);
            $table->string('owner_key', 191);
            $table->unsignedInteger('revision_number')->default(1);
            $table->uuid('parent_revision_id')->nullable();
            $table->unsignedSmallInteger('source_page')->nullable();
            $table->char('derivation_key', 64)->nullable();
            $table->string('object_path', 500)->unique();
            $table->string('lifecycle_state', 24)->default('writing');
            $table->string('mime_type', 80)->nullable();
            $table->unsignedBigInteger('byte_size')->default(0);
            $table->char('payload_sha256', 64);
            $table->char('sha256', 64)->nullable();
            $table->string('processor', 255)->nullable();
            $table->string('scan_signature', 160)->nullable();
            $table->string('failure_code', 64)->nullable();
            $table->timestamps();

            $table->unique(['asset_id', 'revision_number'], 'managed_asset_revision_number_unique');
            $table->unique(['parent_revision_id', 'derivation_key', 'source_page'], 'managed_asset_derived_page_unique');
            $table->index(['family', 'owner_key', 'lifecycle_state'], 'managed_asset_owner_state_index');
            $table->index(['office_key', 'lifecycle_state'], 'managed_asset_office_state_index');
            $table->index('parent_revision_id', 'managed_asset_parent_revision_index');
        });
        Schema::table('managed_asset_revisions', function (Blueprint $table): void {
            $table->foreign('parent_revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_operation_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('operation_kind', 16);
            $table->string('family', 32);
            $table->string('owner_key', 191);
            $table->char('operation_hash', 64);
            $table->char('payload_sha256', 64);
            $table->string('receipt_state', 24)->default('writing');
            $table->uuid('revision_id')->nullable();
            $table->uuid('source_revision_id')->nullable();
            $table->string('failure_code', 64)->nullable();
            $table->timestamps();

            $table->unique(['family', 'owner_key', 'operation_hash'], 'managed_asset_operation_identity_unique');
            $table->index(['family', 'owner_key', 'receipt_state'], 'managed_asset_receipt_owner_state_index');
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
            $table->foreign('source_revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_capacity_reservations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('operation_id')->nullable()->unique();
            $table->uuid('revision_id')->nullable();
            $table->uuid('source_revision_id')->nullable();
            $table->string('family', 32);
            $table->string('office_key', 80);
            $table->string('owner_key', 191);
            $table->string('reservation_kind', 16);
            $table->unsignedBigInteger('generation')->default(1);
            $table->string('reservation_state', 24)->default('reserved');
            $table->unsignedBigInteger('reserved_bytes');
            $table->unsignedBigInteger('observed_bytes')->default(0);
            $table->string('object_path', 500)->nullable();
            $table->string('work_path', 500)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['reservation_state', 'expires_at'], 'managed_asset_reservation_expiry_index');
            $table->index(['office_key', 'reservation_state'], 'managed_asset_reservation_office_state_index');
            $table->index(['family', 'owner_key', 'reservation_state'], 'managed_asset_reservation_owner_state_index');
            $table->foreign('operation_id')
                ->references('id')
                ->on('managed_asset_operation_receipts')
                ->restrictOnDelete();
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
            $table->foreign('source_revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_allocations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('revision_id')->unique();
            $table->string('family', 32);
            $table->string('office_key', 80);
            $table->string('owner_key', 191);
            $table->string('allocation_kind', 16);
            $table->string('object_path', 500)->unique();
            $table->unsignedBigInteger('charged_bytes');
            $table->string('allocation_state', 16)->default('present');
            $table->timestamp('reclaimed_at')->nullable();
            $table->timestamps();

            $table->index(['family', 'owner_key', 'allocation_state'], 'managed_asset_allocation_owner_state_index');
            $table->index(['office_key', 'allocation_state'], 'managed_asset_allocation_office_state_index');
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_references', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('revision_id');
            $table->string('owner_key', 191);
            $table->string('reference_type', 48);
            $table->string('reference_key', 191);
            $table->string('reference_state', 16)->default('active');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['revision_id', 'owner_key', 'reference_type', 'reference_key'], 'managed_asset_reference_identity_unique');
            $table->index(['revision_id', 'reference_state'], 'managed_asset_reference_state_index');
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_holds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('revision_id');
            $table->string('owner_key', 191);
            $table->char('hold_key', 64);
            $table->string('hold_mode', 20);
            $table->string('hold_state', 16)->default('active');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['revision_id', 'hold_key'], 'managed_asset_hold_identity_unique');
            $table->index(['revision_id', 'hold_state', 'hold_mode'], 'managed_asset_hold_state_index');
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_read_claims', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('revision_id');
            $table->string('claim_state', 16)->default('open');
            $table->timestamp('opened_at');
            $table->timestamp('expires_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['revision_id', 'claim_state', 'expires_at'], 'managed_asset_read_claim_state_index');
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_asset_destruction_claims', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('revision_id');
            $table->char('operation_hash', 64);
            $table->unsignedBigInteger('generation')->default(1);
            $table->string('claim_state', 16)->default('claimed');
            $table->unsignedBigInteger('expected_bytes');
            $table->unsignedBigInteger('reclaimed_bytes')->nullable();
            $table->string('failure_code', 64)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['revision_id', 'operation_hash'], 'managed_asset_destruction_identity_unique');
            $table->index(['revision_id', 'claim_state'], 'managed_asset_destruction_state_index');
            $table->foreign('revision_id')
                ->references('revision_id')
                ->on('managed_asset_revisions')
                ->restrictOnDelete();
        });

        Schema::create('managed_storage_capacity_measurements', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('measurement_state', 16)->default('unknown');
            $table->string('inventory_state', 16)->default('unknown');
            $table->unsignedBigInteger('unknown_file_count')->default(0);
            $table->unsignedBigInteger('unknown_byte_size')->default(0);
            $table->unsignedBigInteger('total_bytes')->nullable();
            $table->unsignedBigInteger('free_bytes')->nullable();
            $table->unsignedBigInteger('physical_safety_reserve_bytes')->nullable();
            $table->unsignedBigInteger('application_ceiling_bytes')->nullable();
            $table->unsignedBigInteger('registrar_office_ceiling_bytes')->nullable();
            $table->string('measurement_source', 500)->nullable();
            $table->timestamp('measured_at')->nullable();
            $table->timestamp('inventory_measured_at')->nullable();
            $table->timestamps();
        });

        Schema::create('managed_storage_reconciliation_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('run_state', 16)->default('running');
            $table->json('result_counts')->nullable();
            $table->string('failure_code', 64)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['run_state', 'started_at'], 'managed_storage_reconciliation_state_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('managed_storage_reconciliation_runs');
        Schema::dropIfExists('managed_storage_capacity_measurements');
        Schema::dropIfExists('managed_asset_destruction_claims');
        Schema::dropIfExists('managed_asset_read_claims');
        Schema::dropIfExists('managed_asset_holds');
        Schema::dropIfExists('managed_asset_references');
        Schema::dropIfExists('managed_asset_allocations');
        Schema::dropIfExists('managed_asset_capacity_reservations');
        Schema::dropIfExists('managed_asset_operation_receipts');
        Schema::dropIfExists('managed_asset_revisions');
    }
};

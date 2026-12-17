<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_preservation_custody_operations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('runtime_identity', 120);
            $table->char('operation_hash', 64);
            $table->char('manifest_sha256', 64);
            $table->string('operation_kind', 24);
            $table->char('request_sha256', 64);
            $table->longText('manifest_contents');
            $table->string('operation_state', 24)->default('registered');
            $table->unsignedInteger('entry_count');
            $table->unsignedBigInteger('observed_bytes');
            $table->unsignedInteger('expected_state_version')->nullable();
            $table->uuid('audit_receipt_id')->nullable();
            $table->timestamps();

            $table->unique(['runtime_identity', 'operation_hash'], 'custody_operation_identity_unique');
            $table->index(['runtime_identity', 'operation_state'], 'custody_operation_state_index');
        });

        Schema::create('storage_preservation_custody_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('runtime_identity', 120);
            $table->string('root_identity', 500);
            $table->string('object_locator', 500);
            $table->unsignedBigInteger('observed_byte_size');
            $table->unsignedBigInteger('observed_mtime');
            $table->char('manifest_sha256', 64);
            $table->string('manifest_identity', 191);
            $table->string('manifest_entry_key', 191);
            $table->json('provenance_references');
            $table->string('system_custodian', 191);
            $table->string('allocation_key', 80)->default('system');
            $table->string('ownership_state', 32)->default('ownership_unresolved');
            $table->string('preservation_state', 32)->default('preservation_only');
            $table->string('entry_state', 24)->default('registered');
            $table->unsignedInteger('state_version')->default(1);
            $table->uuid('operation_id');
            $table->uuid('registration_receipt_id')->nullable();
            $table->timestamps();

            $table->unique(['runtime_identity', 'root_identity', 'object_locator'], 'custody_locator_identity_unique');
            $table->unique(['operation_id', 'manifest_entry_key'], 'custody_operation_entry_unique');
            $table->index(['runtime_identity', 'root_identity', 'entry_state'], 'custody_root_state_index');
            $table->foreign('operation_id')
                ->references('id')
                ->on('storage_preservation_custody_operations')
                ->restrictOnDelete();
        });

        Schema::create('storage_preservation_custody_audits', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('operation_id');
            $table->uuid('custody_entry_id')->nullable();
            $table->string('event_kind', 32);
            $table->char('operation_hash', 64);
            $table->char('manifest_sha256', 64);
            $table->string('operator_identity', 191);
            $table->string('approver_identity', 191);
            $table->string('approval_reference', 191);
            $table->string('quiescence_reference', 191);
            $table->unsignedInteger('expected_state_version')->nullable();
            $table->json('receipt_data');
            $table->timestamps();

            $table->unique(['operation_id', 'event_kind'], 'custody_audit_operation_event_unique');
            $table->index(['custody_entry_id', 'created_at'], 'custody_audit_entry_time_index');
            $table->foreign('operation_id')
                ->references('id')
                ->on('storage_preservation_custody_operations')
                ->restrictOnDelete();
            $table->foreign('custody_entry_id')
                ->references('id')
                ->on('storage_preservation_custody_entries')
                ->restrictOnDelete();
        });

        Schema::create('storage_preservation_custody_recovery_bindings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('source_runtime_identity', 120);
            $table->string('source_root_identity', 500);
            $table->string('target_runtime_identity', 120);
            $table->string('target_root_identity', 500);
            $table->char('manifest_sha256', 64);
            $table->char('binding_identity_sha256', 64)->unique('custody_recovery_binding_identity_unique');
            $table->unsignedInteger('expected_state_version');
            $table->uuid('operation_id');
            $table->uuid('audit_receipt_id');
            $table->timestamps();
            $table->foreign('operation_id')
                ->references('id')
                ->on('storage_preservation_custody_operations')
                ->restrictOnDelete();
            $table->foreign('audit_receipt_id')
                ->references('id')
                ->on('storage_preservation_custody_audits')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Preservation custody history is intentionally irreversible; use a forward migration.');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_demo_benchmark_origins', function (Blueprint $table): void {
            $table->id();
            $table->string('stage', 16);
            $table->char('source_package_sha256', 64);
            $table->string('source_database', 128);
            $table->char('source_database_identity_sha256', 64);
            $table->unsignedBigInteger('source_institution_id');
            $table->string('source_institution_code', 64);
            $table->unsignedBigInteger('source_cycle_id');
            $table->string('source_cycle_code', 64);
            $table->unsignedBigInteger('source_set_id');
            $table->unsignedInteger('source_set_version');
            $table->unsignedBigInteger('source_activation_id');
            $table->unsignedBigInteger('source_program_id');
            $table->string('program_code', 32);
            $table->string('source_revision_identity', 36);
            $table->unsignedBigInteger('source_revision_id');
            $table->unsignedInteger('source_revision_version');
            $table->char('source_content_sha256', 64);
            $table->char('source_fingerprint_sha256', 64);
            $table->char('source_set_content_sha256', 64);
            $table->char('source_schema_sha256', 64);
            $table->foreignId('target_institution_id')->constrained('institutions')->restrictOnDelete();
            $table->string('target_database', 128);
            $table->char('target_database_identity_sha256', 64);
            $table->foreignId('target_academic_cycle_id')->constrained('academic_cycles')->restrictOnDelete();
            $table->foreignId('target_program_id')->constrained('programs')->restrictOnDelete();
            $table->foreignId('target_revision_id')->constrained('admission_benchmark_revisions')->restrictOnDelete();
            $table->string('target_revision_identity', 36);
            $table->char('target_content_sha256', 64);
            $table->char('target_source_fingerprint_sha256', 64);
            $table->char('target_schema_sha256', 64);
            $table->foreignId('target_benchmark_set_id')->constrained('admission_benchmark_sets')->restrictOnDelete();
            $table->foreignId('target_activation_id')->nullable()->constrained('admission_benchmark_activations')->restrictOnDelete();
            $table->unsignedBigInteger('source_export_actor_id');
            $table->foreignId('imported_by_user_id')->constrained('users')->restrictOnDelete();
            $table->char('catalog_mapping_sha256', 64);
            $table->json('excluded_relationships');
            $table->string('idempotency_key', 128);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['target_institution_id', 'target_academic_cycle_id', 'source_package_sha256', 'target_program_id', 'stage'], 'production_demo_origin_package_program_stage_unique');
            $table->unique(['target_benchmark_set_id', 'target_program_id', 'stage'], 'production_demo_origin_set_program_stage_unique');
            $table->unique(['target_revision_id', 'stage'], 'production_demo_origin_revision_stage_unique');
            $table->index(['source_package_sha256', 'target_institution_id', 'target_academic_cycle_id'], 'production_demo_origin_lookup_index');
        });

        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::unprepared("CREATE OR REPLACE FUNCTION reject_production_demo_origin_mutation() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'Production demo benchmark origin records are append-only'; END; \$\$ LANGUAGE plpgsql");
            DB::unprepared('CREATE TRIGGER production_demo_origin_no_update BEFORE UPDATE OR DELETE ON production_demo_benchmark_origins FOR EACH ROW EXECUTE FUNCTION reject_production_demo_origin_mutation()');
            DB::unprepared('CREATE TRIGGER production_demo_origin_no_truncate BEFORE TRUNCATE ON production_demo_benchmark_origins FOR EACH STATEMENT EXECUTE FUNCTION reject_production_demo_origin_mutation()');
        } elseif ($driver === 'sqlite') {
            DB::unprepared("CREATE TRIGGER production_demo_origin_no_update BEFORE UPDATE ON production_demo_benchmark_origins BEGIN SELECT RAISE(ABORT, 'Production demo benchmark origin records are append-only'); END");
            DB::unprepared("CREATE TRIGGER production_demo_origin_no_delete BEFORE DELETE ON production_demo_benchmark_origins BEGIN SELECT RAISE(ABORT, 'Production demo benchmark origin records are append-only'); END");
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS production_demo_origin_no_update ON production_demo_benchmark_origins');
            DB::unprepared('DROP TRIGGER IF EXISTS production_demo_origin_no_truncate ON production_demo_benchmark_origins');
            DB::unprepared('DROP FUNCTION IF EXISTS reject_production_demo_origin_mutation()');
        } elseif ($driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS production_demo_origin_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS production_demo_origin_no_delete');
        }
        Schema::dropIfExists('production_demo_benchmark_origins');
    }
};

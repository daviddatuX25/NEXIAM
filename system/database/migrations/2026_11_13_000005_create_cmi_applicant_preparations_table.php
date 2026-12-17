<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cmi_applicant_preparations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('request_uuid')->unique();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('active_admission_attempt_id')->nullable()->unique('cmi_applicant_preparation_active_attempt_unique');
            $table->uuid('command_key');
            $table->json('program_ids');
            $table->unsignedInteger('next_program_index')->default(0);
            $table->string('state', 24);
            $table->unsignedInteger('eligible_pair_count')->default(0);
            $table->unsignedInteger('queued_pair_count')->default(0);
            $table->unsignedInteger('skipped_current_count')->default(0);
            $table->unsignedInteger('held_pair_count')->default(0);
            $table->string('reason', 96)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['actor_id', 'admission_attempt_id', 'command_key'], 'cmi_applicant_preparation_command_unique');
            $table->index(['admission_attempt_id', 'state'], 'cmi_applicant_preparation_status_index');
        });

        Schema::create('cmi_applicant_preparation_commands', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cmi_applicant_preparation_id')->constrained('cmi_applicant_preparations')->cascadeOnDelete();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->uuid('command_key');
            $table->unique(['actor_id', 'admission_attempt_id', 'command_key'], 'cmi_applicant_preparation_commands_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmi_applicant_preparation_commands');
        Schema::dropIfExists('cmi_applicant_preparations');
    }
};

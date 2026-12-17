<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cmi_pair_works', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_attempt_id')->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->char('context_identity', 64);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('consultation_session_id')->nullable()->constrained('consultation_sessions')->nullOnDelete();
            $table->foreignId('consultation_assignment_id')->nullable()->constrained('consultation_assignments')->nullOnDelete();
            $table->json('pinned_context');
            $table->uuid('claim_token')->unique();
            $table->timestamp('claim_expires_at')->nullable();
            $table->uuid('command_key');
            $table->char('preview_identity', 64)->nullable();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('state', 24);
            $table->timestamp('execution_started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('reason', 96)->nullable();
            $table->json('attempt_history')->nullable();
            $table->timestamps();

            $table->unique(
                ['institution_id', 'admission_attempt_id', 'program_id', 'context_identity'],
                'cmi_pair_works_scope_unique',
            );
            $table->index(['state', 'claim_expires_at'], 'cmi_pair_works_claim_expiry_index');
            $table->index(['consultation_session_id', 'consultation_assignment_id'], 'cmi_pair_works_session_assignment_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmi_pair_works');
    }
};

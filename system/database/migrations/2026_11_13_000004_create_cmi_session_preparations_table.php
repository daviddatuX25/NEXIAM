<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cmi_session_preparations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('request_uuid')->unique();
            $table->foreignId('consultation_session_id')->constrained('consultation_sessions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('published_version');
            $table->unsignedBigInteger('assignment_ceiling_id');
            $table->string('state', 24);
            $table->unsignedBigInteger('last_assignment_id')->nullable();
            $table->unsignedInteger('assignments_processed')->default(0);
            $table->unsignedInteger('eligible_pair_count')->default(0);
            $table->unsignedInteger('queued_pair_count')->default(0);
            $table->unsignedInteger('skipped_current_count')->default(0);
            $table->unsignedInteger('held_pair_count')->default(0);
            $table->unsignedInteger('failed_pair_count')->default(0);
            $table->string('reason', 96)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(
                ['consultation_session_id', 'published_version'],
                'cmi_session_preparations_publish_version_unique',
            );
            $table->index(['state', 'updated_at'], 'cmi_session_preparations_recovery_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmi_session_preparations');
    }
};

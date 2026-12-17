<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_benchmark_drafts', function (Blueprint $table): void {
            $table->string('draft_protocol', 32)->default('legacy');
            $table->uuid('draft_identity')->nullable()->unique();
            $table->string('target_definition_identity', 96)->nullable();
        });
        Schema::table('admission_benchmark_revisions', function (Blueprint $table): void {
            $table->uuid('revision_identity')->nullable()->unique();
            $table->string('content_sha256', 64)->nullable();
            $table->string('predecessor_sha256', 64)->nullable();
            $table->string('authoring_version', 64)->nullable();
            $table->string('digest_version', 64)->nullable();
            $table->string('target_definition_identity', 96)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('admission_benchmark_drafts')
            ->where('draft_protocol', 'incomplete_successor')
            ->exists()) {
            throw new RuntimeException('Successor benchmark drafts exist; refusing to remove their protocol and integrity identities.');
        }

        Schema::table('admission_benchmark_revisions', function (Blueprint $table): void {
            $table->dropUnique(['revision_identity']);
            $table->dropColumn(['revision_identity', 'content_sha256', 'predecessor_sha256', 'authoring_version', 'digest_version', 'target_definition_identity']);
        });
        Schema::table('admission_benchmark_drafts', function (Blueprint $table): void {
            $table->dropUnique(['draft_identity']);
            $table->dropColumn(['draft_identity', 'draft_protocol', 'target_definition_identity']);
        });
    }
};

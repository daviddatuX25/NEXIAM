<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intake_requirements', function (Blueprint $table): void {
            if (! Schema::hasColumn('intake_requirements', 'details_plain_text')) {
                $table->text('details_plain_text')->nullable()->after('label');
            }
            if (! Schema::hasColumn('intake_requirements', 'current_policy_id')) {
                $table->unsignedBigInteger('current_policy_id')->nullable()->after('version');
            }
        });

        if (! Schema::hasTable('intake_requirement_policies')) {
            Schema::create('intake_requirement_policies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('intake_requirement_id')->constrained('intake_requirements')->cascadeOnDelete();
                $table->unsignedInteger('revision')->default(1);
                $table->unsignedBigInteger('predecessor_policy_id')->nullable();
                $table->unsignedInteger('root_version')->default(1);
                $table->string('label', 255);
                $table->text('details_plain_text')->nullable();
                $table->string('applicant_track', 32)->default('all');
                $table->string('item_kind', 32)->default('document');
                $table->boolean('is_mandatory')->default(true);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->boolean('online_submission_enabled')->default(false);
                $table->boolean('show_optional_upload_on_apply')->default(false);
                $table->string('condition_mode', 16)->default('ALL');
                $table->unsignedBigInteger('sample_revision_id')->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['intake_requirement_id', 'revision']);
                $table->index(['intake_requirement_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('intake_requirement_policy_conditions')) {
            Schema::create('intake_requirement_policy_conditions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('policy_id')->constrained('intake_requirement_policies')->cascadeOnDelete();
                $table->string('field_key', 64);
                $table->string('equals_value', 16);

                $table->unique(['policy_id', 'field_key']);
            });
        }

        Schema::table('intake_requirements', function (Blueprint $table): void {
            $table->foreign('current_policy_id')
                ->references('id')
                ->on('intake_requirement_policies')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('intake_requirements', function (Blueprint $table): void {
            if (Schema::hasColumn('intake_requirements', 'current_policy_id')) {
                $table->dropForeign(['current_policy_id']);
                $table->dropColumn('current_policy_id');
            }
            if (Schema::hasColumn('intake_requirements', 'details_plain_text')) {
                $table->dropColumn('details_plain_text');
            }
        });

        Schema::dropIfExists('intake_requirement_policy_conditions');
        Schema::dropIfExists('intake_requirement_policies');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->string('shs_completion_status', 24)->nullable();
            $table->string('shs_school_address', 500)->nullable();
            $table->unsignedTinyInteger('shs_completion_month')->nullable();
            $table->unsignedSmallInteger('shs_completion_year')->nullable();
            $table->string('prior_school_address', 500)->nullable();
            $table->unsignedTinyInteger('prior_attended_month')->nullable();
            $table->unsignedSmallInteger('prior_attended_year')->nullable();
            $table->string('als_provider_name')->nullable();
            $table->string('als_provider_address', 500)->nullable();
            $table->unsignedTinyInteger('als_completion_month')->nullable();
            $table->unsignedSmallInteger('als_completion_year')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->dropColumn([
                'shs_completion_status', 'shs_school_address', 'shs_completion_month', 'shs_completion_year',
                'prior_school_address', 'prior_attended_month', 'prior_attended_year',
                'als_provider_name', 'als_provider_address', 'als_completion_month', 'als_completion_year',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->unsignedBigInteger('education_catalog_entry_id')->nullable()->index();
            $table->unsignedInteger('education_catalog_entry_version')->nullable();
            $table->string('education_catalog_choice', 16)->nullable();
            $table->json('education_catalog_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->dropIndex(['education_catalog_entry_id']);
            $table->dropColumn([
                'education_catalog_entry_id',
                'education_catalog_entry_version',
                'education_catalog_choice',
                'education_catalog_snapshot',
            ]);
        });
    }
};

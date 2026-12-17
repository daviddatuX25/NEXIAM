<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('education_catalog_entries', function (Blueprint $table): void {
            $table->string('qualification_level', 24)->nullable();
            $table->string('discipline_code', 64)->nullable();
            $table->string('discipline_name', 255)->nullable();
            $table->json('classification_provenance')->nullable();
            $table->index(
                ['institution_id', 'category', 'is_active', 'qualification_level', 'discipline_code', 'id'],
                'education_catalog_bounded_lookup_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('education_catalog_entries', function (Blueprint $table): void {
            $table->dropIndex('education_catalog_bounded_lookup_index');
            $table->dropColumn([
                'qualification_level',
                'discipline_code',
                'discipline_name',
                'classification_provenance',
            ]);
        });
    }
};

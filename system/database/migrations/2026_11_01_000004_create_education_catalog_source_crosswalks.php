<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('education_catalog_entries', function (Blueprint $table): void {
            $table->unique(['institution_id', 'id'], 'education_catalog_entry_institution_identity_unique');
        });

        Schema::create('education_catalog_source_crosswalks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('education_catalog_entry_id');
            $table->string('source_namespace', 120);
            $table->string('source_key', 191);
            $table->text('source_url')->nullable();
            $table->string('source_as_of', 255)->nullable();
            $table->string('source_version', 255)->nullable();
            $table->string('source_category', 64)->nullable();
            $table->string('source_classification', 64)->nullable();
            $table->string('source_status', 64)->nullable();
            $table->timestamps();
            $table->unique(
                ['institution_id', 'source_namespace', 'source_key'],
                'education_catalog_source_identity_unique',
            );
            $table->unique('education_catalog_entry_id', 'education_catalog_source_entry_unique');
            $table->foreign(
                ['institution_id', 'education_catalog_entry_id'],
                'education_catalog_source_entry_institution_foreign',
            )->references(['institution_id', 'id'])
                ->on('education_catalog_entries')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_catalog_source_crosswalks');

        Schema::table('education_catalog_entries', function (Blueprint $table): void {
            $table->dropUnique('education_catalog_entry_institution_identity_unique');
        });
    }
};

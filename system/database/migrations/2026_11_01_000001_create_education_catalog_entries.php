<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_catalog_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('category', 32);
            $table->string('name', 255);
            $table->string('acronym', 32)->nullable();
            $table->string('classification', 24)->nullable();
            $table->json('aliases');
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['institution_id', 'category', 'id']);
            $table->index(['institution_id', 'category', 'is_active', 'name']);
        });

        Schema::create('education_catalog_command_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->foreignId('education_catalog_entry_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('entry_version');
            $table->timestamp('created_at')->useCurrent();
            $table->json('result_snapshot');
            $table->unique(['institution_id', 'actor_user_id', 'idempotency_key'], 'education_catalog_receipt_identity_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_catalog_command_receipts');
        Schema::dropIfExists('education_catalog_entries');
    }
};

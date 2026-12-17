<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_catalog_lifecycle_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->json('result_snapshot');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(
                ['institution_id', 'actor_user_id', 'idempotency_key'],
                'education_catalog_lifecycle_receipt_identity_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_catalog_lifecycle_receipts');
    }
};

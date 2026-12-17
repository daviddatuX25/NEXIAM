<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_document_session_upload_locks', function (Blueprint $table): void {
            $table->unsignedBigInteger('slot_one_generation')->nullable();
            $table->timestamp('slot_one_lease_until')->nullable();
            $table->unsignedBigInteger('slot_two_generation')->nullable();
            $table->timestamp('slot_two_lease_until')->nullable();
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Document upload stream generations are retained; disable new ingress instead of removing their fencing state.');
    }
};

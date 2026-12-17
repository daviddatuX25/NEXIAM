<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('managed_asset_destruction_claims', function (Blueprint $table): void {
            $table->unsignedBigInteger('pre_unlink_bytes')->nullable();
            $table->boolean('pre_unlink_present')->nullable();
            $table->timestamp('unlink_started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('managed_asset_destruction_claims', function (Blueprint $table): void {
            $table->dropColumn(['pre_unlink_bytes', 'pre_unlink_present', 'unlink_started_at']);
        });
    }
};

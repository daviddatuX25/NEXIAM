<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('managed_asset_allocations', function (Blueprint $table): void {
            $table->unsignedBigInteger('sweep_ordinal')->nullable()->unique();
        });
        Schema::table('managed_storage_capacity_measurements', function (Blueprint $table): void {
            $table->unsignedBigInteger('allocation_sweep_ordinal')->default(0);
        });
        Schema::create('managed_asset_allocation_sweeps', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('cursor_ordinal')->nullable();
            $table->unsignedBigInteger('highwater_ordinal')->nullable();
            $table->timestamps();
        });

        DB::table('managed_storage_capacity_measurements')->insertOrIgnore([
            'id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ordinal = 0;
        DB::table('managed_asset_allocations')
            ->orderBy('created_at')
            ->orderBy('revision_id')
            ->chunk(500, function ($allocations) use (&$ordinal): void {
                foreach ($allocations as $allocation) {
                    $ordinal++;
                    DB::table('managed_asset_allocations')
                        ->where('revision_id', $allocation->revision_id)
                        ->update(['sweep_ordinal' => $ordinal]);
                }
            });
        DB::table('managed_storage_capacity_measurements')->where('id', 1)->update(['allocation_sweep_ordinal' => $ordinal]);
        DB::table('managed_asset_allocation_sweeps')->insert([
            'id' => 1,
            'cursor_ordinal' => null,
            'highwater_ordinal' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('managed_asset_allocation_sweeps');
        Schema::table('managed_storage_capacity_measurements', function (Blueprint $table): void {
            $table->dropColumn('allocation_sweep_ordinal');
        });
        Schema::table('managed_asset_allocations', function (Blueprint $table): void {
            $table->dropUnique(['sweep_ordinal']);
            $table->dropColumn('sweep_ordinal');
        });
    }
};

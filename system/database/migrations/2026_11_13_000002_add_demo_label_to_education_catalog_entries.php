<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('education_catalog_entries', function (Blueprint $table): void {
            $table->string('demo_label', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('education_catalog_entries', function (Blueprint $table): void {
            $table->dropColumn('demo_label');
        });
    }
};

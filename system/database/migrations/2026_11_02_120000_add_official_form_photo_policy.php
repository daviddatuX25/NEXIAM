<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intake_requirement_policies', function (Blueprint $table): void {
            $table->boolean('include_photo_on_official_form')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('intake_requirement_policies', function (Blueprint $table): void {
            $table->dropColumn('include_photo_on_official_form');
        });
    }
};

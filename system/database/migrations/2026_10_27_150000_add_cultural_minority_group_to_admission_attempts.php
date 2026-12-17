<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->string('cultural_minority_group', 255)->nullable()->after('indigenous_peoples_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->dropColumn('cultural_minority_group');
        });
    }
};

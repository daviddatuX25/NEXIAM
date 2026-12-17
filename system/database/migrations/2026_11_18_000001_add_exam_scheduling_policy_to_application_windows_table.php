<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_windows', function (Blueprint $table): void {
            $table->boolean('exam_scheduling_requires_acceptance')->default(true)->after('status');
            $table->unsignedInteger('version')->default(1)->after('exam_scheduling_requires_acceptance');
        });
    }

    public function down(): void
    {
        Schema::table('application_windows', function (Blueprint $table): void {
            $table->dropColumn(['exam_scheduling_requires_acceptance', 'version']);
        });
    }
};

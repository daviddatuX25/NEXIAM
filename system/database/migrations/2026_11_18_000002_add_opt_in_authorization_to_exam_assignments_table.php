<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        Schema::table('exam_assignments', function (Blueprint $table) use ($driver): void {
            if ($driver === 'sqlite') {
                // SQLite cannot ALTER TABLE ADD CONSTRAINT FOREIGN KEY without rebuilding the table,
                // which is blocked by triggers on downstream allocation/binding tables referencing exam_assignments.
                $table->boolean('authorized_without_acceptance')->default(false);
                $table->unsignedBigInteger('authorized_window_id')->nullable();
                $table->index('authorized_window_id', 'exam_assignments_authorized_window_idx');
            } else {
                $table->boolean('authorized_without_acceptance')->default(false)->after('status');
                $table->foreignId('authorized_window_id')
                    ->nullable()
                    ->after('authorized_without_acceptance')
                    ->constrained('application_windows')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        Schema::table('exam_assignments', function (Blueprint $table) use ($driver): void {
            if ($driver !== 'sqlite') {
                $table->dropConstrainedForeignId('authorized_window_id');
            } else {
                $table->dropIndex('exam_assignments_authorized_window_idx');
                $table->dropColumn('authorized_window_id');
            }
            $table->dropColumn('authorized_without_acceptance');
        });
    }
};

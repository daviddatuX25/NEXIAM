<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('applicant_office_inquiries', function (Blueprint $table): void {
            $table->foreignId('predecessor_inquiry_id')
                ->nullable()
                ->constrained('applicant_office_inquiries', 'id', 'office_inquiries_predecessor_fk')
                ->restrictOnDelete();
            $table->foreignId('handler_user_id')
                ->nullable()
                ->constrained('users', 'id', 'office_inquiries_handler_fk')
                ->restrictOnDelete();
            $table->foreignId('handler_claimed_by_user_id')
                ->nullable()
                ->constrained('users', 'id', 'office_inquiries_handler_claimed_by_fk')
                ->restrictOnDelete();
            $table->timestamp('handler_claimed_at')->nullable();
            $table->foreignId('handler_released_by_user_id')
                ->nullable()
                ->constrained('users', 'id', 'office_inquiries_handler_released_by_fk')
                ->restrictOnDelete();
            $table->timestamp('handler_released_at')->nullable();
            $table->unsignedBigInteger('handler_version')->default(0);

            $table->index('predecessor_inquiry_id', 'office_inquiries_predecessor_id_idx');
            $table->index(['handler_user_id', 'status', 'id'], 'office_inquiries_handler_status_id_idx');
        });

        $this->installChecks();
    }

    private function installChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE applicant_office_inquiries ADD CONSTRAINT office_inquiries_handler_version_nonnegative CHECK (handler_version >= 0)');
            DB::statement('ALTER TABLE applicant_office_inquiries ADD CONSTRAINT office_inquiries_predecessor_not_self CHECK (predecessor_inquiry_id IS NULL OR predecessor_inquiry_id <> id)');
        } elseif ($driver === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                $suffix = strtolower($event);
                DB::statement(
                    "CREATE TRIGGER office_inquiries_handler_version_nonnegative_{$suffix} BEFORE {$event} ON applicant_office_inquiries "
                    ."WHEN NOT (NEW.handler_version >= 0) BEGIN SELECT RAISE(ABORT, 'office_inquiries_handler_version_nonnegative'); END",
                );
                DB::statement(
                    "CREATE TRIGGER office_inquiries_predecessor_not_self_{$suffix} BEFORE {$event} ON applicant_office_inquiries "
                    .'WHEN NOT (NEW.predecessor_inquiry_id IS NULL OR NEW.predecessor_inquiry_id <> NEW.id) '
                    ."BEGIN SELECT RAISE(ABORT, 'office_inquiries_predecessor_not_self'); END",
                );
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE applicant_office_inquiries DROP CONSTRAINT IF EXISTS office_inquiries_handler_version_nonnegative');
            DB::statement('ALTER TABLE applicant_office_inquiries DROP CONSTRAINT IF EXISTS office_inquiries_predecessor_not_self');
        } elseif ($driver === 'sqlite') {
            foreach (['insert', 'update'] as $event) {
                DB::statement("DROP TRIGGER IF EXISTS office_inquiries_handler_version_nonnegative_{$event}");
                DB::statement("DROP TRIGGER IF EXISTS office_inquiries_predecessor_not_self_{$event}");
            }
        }

        Schema::table('applicant_office_inquiries', function (Blueprint $table): void {
            $table->dropIndex('office_inquiries_handler_status_id_idx');
            $table->dropIndex('office_inquiries_predecessor_id_idx');
            $table->dropForeign('office_inquiries_handler_released_by_fk');
            $table->dropForeign('office_inquiries_handler_claimed_by_fk');
            $table->dropForeign('office_inquiries_handler_fk');
            $table->dropForeign('office_inquiries_predecessor_fk');
            $table->dropColumn([
                'handler_version',
                'handler_released_at',
                'handler_released_by_user_id',
                'handler_claimed_at',
                'handler_claimed_by_user_id',
                'handler_user_id',
                'predecessor_inquiry_id',
            ]);
        });
    }
};

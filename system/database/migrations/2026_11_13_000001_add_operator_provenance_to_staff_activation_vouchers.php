<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHECK_NAME = 'staff_activation_vouchers_issuer_provenance_check';

    private const INSERT_TRIGGER = 'staff_activation_vouchers_issuer_provenance_insert';

    private const UPDATE_TRIGGER = 'staff_activation_vouchers_issuer_provenance_update';

    private const IMMUTABLE_TRIGGER = 'staff_activation_vouchers_issuer_provenance_immutable';

    private const IMMUTABLE_FUNCTION = 'staff_activation_voucher_issuer_provenance_immutable_fn';

    public function up(): void
    {
        Schema::table('staff_activation_vouchers', function (Blueprint $table): void {
            $table->string('issuer_type', 32)->default('staff');
            $table->string('operator_reference')->nullable();
            $table->dropForeign(['issued_by_user_id']);
            $table->unsignedBigInteger('issued_by_user_id')->nullable()->change();
            $table->foreign('issued_by_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        if (DB::getDriverName() === 'sqlite') {
            $this->createSqliteIssuerTriggers();

            return;
        }

        DB::statement('ALTER TABLE staff_activation_vouchers ADD CONSTRAINT '.self::CHECK_NAME.' CHECK ('.self::issuerInvariant().')');

        if (DB::getDriverName() === 'pgsql') {
            $this->createPostgresIssuerImmutabilityTrigger();
        }
    }

    public function down(): void
    {
        if (DB::table('staff_activation_vouchers')->where('issuer_type', '!=', 'staff')
            ->orWhereNull('issued_by_user_id')->exists()) {
            throw new RuntimeException('Cannot roll back operator voucher provenance while operator-issued vouchers exist.');
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS '.self::INSERT_TRIGGER);
            DB::unprepared('DROP TRIGGER IF EXISTS '.self::UPDATE_TRIGGER);
            DB::unprepared('DROP TRIGGER IF EXISTS '.self::IMMUTABLE_TRIGGER);
        } else {
            DB::statement('ALTER TABLE staff_activation_vouchers DROP CONSTRAINT '.self::CHECK_NAME);

            if (DB::getDriverName() === 'pgsql') {
                DB::unprepared('DROP TRIGGER IF EXISTS '.self::IMMUTABLE_TRIGGER.' ON staff_activation_vouchers');
                DB::unprepared('DROP FUNCTION IF EXISTS '.self::IMMUTABLE_FUNCTION.'()');
            }
        }

        Schema::table('staff_activation_vouchers', function (Blueprint $table): void {
            $table->dropForeign(['issued_by_user_id']);
            $table->unsignedBigInteger('issued_by_user_id')->nullable(false)->change();
            $table->foreign('issued_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->dropColumn(['issuer_type', 'operator_reference']);
        });
    }

    private function createSqliteIssuerTriggers(): void
    {
        $invariant = self::sqliteIssuerInvariant();
        DB::unprepared('CREATE TRIGGER '.self::INSERT_TRIGGER.' BEFORE INSERT ON staff_activation_vouchers WHEN NOT ('.$invariant.') BEGIN SELECT RAISE(ABORT, \'Invalid staff activation voucher issuer provenance.\'); END');
        DB::unprepared('CREATE TRIGGER '.self::UPDATE_TRIGGER.' BEFORE UPDATE OF issuer_type, issued_by_user_id, operator_reference ON staff_activation_vouchers WHEN NOT ('.$invariant.') BEGIN SELECT RAISE(ABORT, \'Invalid staff activation voucher issuer provenance.\'); END');
        DB::unprepared('CREATE TRIGGER '.self::IMMUTABLE_TRIGGER.' BEFORE UPDATE OF issuer_type, issued_by_user_id, operator_reference ON staff_activation_vouchers WHEN OLD.issuer_type IS NOT NEW.issuer_type OR OLD.issued_by_user_id IS NOT NEW.issued_by_user_id OR OLD.operator_reference IS NOT NEW.operator_reference BEGIN SELECT RAISE(ABORT, \'Staff activation voucher issuer provenance is immutable.\'); END');
    }

    private static function sqliteIssuerInvariant(): string
    {
        return "(NEW.issuer_type = 'staff' AND NEW.issued_by_user_id IS NOT NULL AND NEW.operator_reference IS NULL) OR (NEW.issuer_type = 'bootstrap_operator' AND NEW.issued_by_user_id IS NULL AND NEW.operator_reference IS NOT NULL AND length(trim(NEW.operator_reference)) > 0)";
    }

    private function createPostgresIssuerImmutabilityTrigger(): void
    {
        DB::unprepared('CREATE OR REPLACE FUNCTION '.self::IMMUTABLE_FUNCTION.'() RETURNS trigger AS $$ BEGIN IF OLD.issuer_type IS DISTINCT FROM NEW.issuer_type OR OLD.issued_by_user_id IS DISTINCT FROM NEW.issued_by_user_id OR OLD.operator_reference IS DISTINCT FROM NEW.operator_reference THEN RAISE EXCEPTION \'Staff activation voucher issuer provenance is immutable.\' USING ERRCODE = \'23514\'; END IF; RETURN NEW; END; $$ LANGUAGE plpgsql');
        DB::unprepared('CREATE TRIGGER '.self::IMMUTABLE_TRIGGER.' BEFORE UPDATE OF issuer_type, issued_by_user_id, operator_reference ON staff_activation_vouchers FOR EACH ROW EXECUTE FUNCTION '.self::IMMUTABLE_FUNCTION.'()');
    }

    private static function issuerInvariant(): string
    {
        return "(issuer_type = 'staff' AND issued_by_user_id IS NOT NULL AND operator_reference IS NULL) OR (issuer_type = 'bootstrap_operator' AND issued_by_user_id IS NULL AND operator_reference IS NOT NULL AND length(trim(operator_reference)) > 0)";
    }
};

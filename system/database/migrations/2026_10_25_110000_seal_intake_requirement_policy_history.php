<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION nexiam_deny_requirement_policy_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Requirement policy history is append-only';
END;
$$;
CREATE OR REPLACE TRIGGER immutable_requirement_policy BEFORE UPDATE OR DELETE ON intake_requirement_policies
FOR EACH ROW EXECUTE FUNCTION nexiam_deny_requirement_policy_mutation();
CREATE OR REPLACE TRIGGER immutable_requirement_condition BEFORE UPDATE OR DELETE ON intake_requirement_policy_conditions
FOR EACH ROW EXECUTE FUNCTION nexiam_deny_requirement_policy_mutation();
CREATE OR REPLACE FUNCTION nexiam_check_requirement_condition_seal() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM intake_requirement_policies proposed
        JOIN intake_requirements root ON root.id = proposed.intake_requirement_id
        JOIN intake_requirement_policies published ON published.id = root.current_policy_id
        WHERE proposed.id = NEW.policy_id AND proposed.revision <= published.revision
    ) THEN
        RAISE EXCEPTION 'Published requirement conditions are append-only';
    END IF;
    RETURN NEW;
END;
$$;
CREATE OR REPLACE TRIGGER sealed_requirement_conditions BEFORE INSERT ON intake_requirement_policy_conditions
FOR EACH ROW EXECUTE FUNCTION nexiam_check_requirement_condition_seal();
SQL);

            return;
        }
        if ($driver !== 'sqlite') {
            throw new \RuntimeException('Requirement history protection requires PostgreSQL or SQLite.');
        }
        foreach (['intake_requirement_policies', 'intake_requirement_policy_conditions'] as $table) {
            foreach (['UPDATE', 'DELETE'] as $operation) {
                $trigger = $table.'_immutable_'.strtolower($operation);
                DB::unprepared("CREATE TRIGGER {$trigger} BEFORE {$operation} ON {$table} BEGIN SELECT RAISE(ABORT, 'Requirement policy history is append-only'); END");
            }
        }
        DB::unprepared(<<<'SQL'
CREATE TRIGGER sealed_requirement_conditions BEFORE INSERT ON intake_requirement_policy_conditions
WHEN EXISTS (
    SELECT 1 FROM intake_requirement_policies proposed
    JOIN intake_requirements root ON root.id = proposed.intake_requirement_id
    JOIN intake_requirement_policies published ON published.id = root.current_policy_id
    WHERE proposed.id = NEW.policy_id AND proposed.revision <= published.revision
)
BEGIN
    SELECT RAISE(ABORT, 'Published requirement conditions are append-only');
END
SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new \RuntimeException('Requirement history protection is forward-only; disable new ingress without deleting evidence.');
    }
};

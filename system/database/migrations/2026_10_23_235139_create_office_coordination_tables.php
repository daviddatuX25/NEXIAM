<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_coordination_conversations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('academic_cycle_id')->constrained('academic_cycles')->restrictOnDelete();
            $table->foreignUuid('practice_fixture_set_id')->nullable()->constrained('practice_fixture_sets')->restrictOnDelete();
            $table->string('origin_office', 16);
            $table->string('recipient_office', 16);
            $table->string('subject', 120);
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('admission_attempt_id')->nullable()->constrained('admission_attempts')->restrictOnDelete();
            $table->foreignId('consultation_session_id')->nullable()->constrained('consultation_sessions')->restrictOnDelete();
            $table->foreignId('applicant_office_inquiry_id')->nullable()->constrained('applicant_office_inquiries')->restrictOnDelete();
            $table->string('status', 16)->default('open');
            $table->unsignedBigInteger('version')->default(1);
            $table->unsignedBigInteger('latest_sequence')->default(1);
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['id', 'academic_cycle_id'], 'office_coordination_conv_cycle_unique');
            $table->unique(['id', 'academic_cycle_id', 'practice_fixture_set_id'], 'office_coordination_conv_scope_unique');
            $table->index(['academic_cycle_id', 'status', 'updated_at'], 'office_coordination_conv_cycle_status_idx');
            $table->index(['academic_cycle_id', 'origin_office', 'recipient_office'], 'office_coordination_conv_offices_idx');
        });

        Schema::create('office_coordination_command_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('academic_cycle_id')->constrained('academic_cycles')->restrictOnDelete();
            $table->foreignUuid('practice_fixture_set_id')->nullable()->constrained('practice_fixture_sets')->restrictOnDelete();
            $table->foreignUuid('conversation_id')->constrained('office_coordination_conversations')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('command', 100);
            $table->string('aggregate_key', 191);
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->uuid('result_message_id')->nullable();
            $table->string('result_status', 16);
            $table->unsignedBigInteger('result_version');
            $table->timestamp('created_at');

            $table->unique(
                ['actor_user_id', 'command', 'aggregate_key', 'idempotency_key'],
                'office_coordination_command_receipt_key_unique',
            );
            $table->unique(['id', 'conversation_id', 'academic_cycle_id'], 'office_coordination_receipt_context_unique');
            $table->foreign(['conversation_id', 'academic_cycle_id'], 'office_coordination_receipt_cycle_fk')
                ->references(['id', 'academic_cycle_id'])
                ->on('office_coordination_conversations')
                ->restrictOnDelete();
            $table->foreign(
                ['conversation_id', 'academic_cycle_id', 'practice_fixture_set_id'],
                'office_coordination_receipt_scope_fk',
            )->references(['id', 'academic_cycle_id', 'practice_fixture_set_id'])
                ->on('office_coordination_conversations')
                ->restrictOnDelete();
        });

        Schema::create('office_coordination_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('office_coordination_conversations')->restrictOnDelete();
            $table->foreignId('academic_cycle_id')->constrained('academic_cycles')->restrictOnDelete();
            $table->foreignUuid('practice_fixture_set_id')->nullable()->constrained('practice_fixture_sets')->restrictOnDelete();
            $table->foreignUuid('command_receipt_id')->constrained('office_coordination_command_receipts')->restrictOnDelete();
            $table->foreignId('sender_user_id')->constrained('users')->restrictOnDelete();
            $table->string('sender_name', 255);
            $table->string('sender_office', 16);
            $table->unsignedBigInteger('sequence');
            $table->longText('body');
            $table->timestamp('created_at');

            $table->unique(['conversation_id', 'sequence'], 'office_coordination_message_sequence_unique');
            $table->unique('command_receipt_id', 'office_coordination_message_receipt_unique');
            $table->foreign(['conversation_id', 'academic_cycle_id'], 'office_coordination_message_cycle_fk')
                ->references(['id', 'academic_cycle_id'])
                ->on('office_coordination_conversations')
                ->restrictOnDelete();
            $table->foreign(
                ['conversation_id', 'academic_cycle_id', 'practice_fixture_set_id'],
                'office_coordination_message_scope_fk',
            )->references(['id', 'academic_cycle_id', 'practice_fixture_set_id'])
                ->on('office_coordination_conversations')
                ->restrictOnDelete();
            $table->foreign(['command_receipt_id', 'conversation_id', 'academic_cycle_id'], 'office_coordination_message_receipt_context_fk')
                ->references(['id', 'conversation_id', 'academic_cycle_id'])
                ->on('office_coordination_command_receipts')
                ->restrictOnDelete();
            $table->index(['conversation_id', 'sender_user_id', 'sequence'], 'office_coordination_message_sender_idx');
        });

        Schema::create('office_coordination_reads', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('office_coordination_conversations')->restrictOnDelete();
            $table->foreignId('academic_cycle_id')->constrained('academic_cycles')->restrictOnDelete();
            $table->foreignUuid('practice_fixture_set_id')->nullable()->constrained('practice_fixture_sets')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('last_read_sequence')->default(0);
            $table->timestamp('last_read_at');

            $table->unique(['conversation_id', 'user_id'], 'office_coordination_read_user_unique');
            $table->foreign(['conversation_id', 'academic_cycle_id'], 'office_coordination_read_cycle_fk')
                ->references(['id', 'academic_cycle_id'])
                ->on('office_coordination_conversations')
                ->restrictOnDelete();
            $table->foreign(
                ['conversation_id', 'academic_cycle_id', 'practice_fixture_set_id'],
                'office_coordination_read_scope_fk',
            )->references(['id', 'academic_cycle_id', 'practice_fixture_set_id'])
                ->on('office_coordination_conversations')
                ->restrictOnDelete();
            $table->index(['user_id', 'last_read_at'], 'office_coordination_read_user_seen_idx');
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            Schema::getConnection()->statement(<<<'SQL'
                ALTER TABLE office_coordination_conversations
                    ADD CONSTRAINT office_coordination_office_pair_check
                        CHECK (origin_office IN ('registrar', 'guidance')
                            AND recipient_office IN ('registrar', 'guidance')
                            AND origin_office <> recipient_office),
                    ADD CONSTRAINT office_coordination_context_check
                        CHECK (num_nonnulls(admission_attempt_id, consultation_session_id, applicant_office_inquiry_id) <= 1),
                    ADD CONSTRAINT office_coordination_lifecycle_check
                        CHECK (
                            (status = 'open' AND resolved_by_user_id IS NULL AND resolved_at IS NULL)
                            OR (status = 'resolved' AND resolved_by_user_id IS NOT NULL AND resolved_at IS NOT NULL)
                        ),
                    ADD CONSTRAINT office_coordination_version_check
                        CHECK (version >= 1 AND latest_sequence >= 1)
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                ALTER TABLE office_coordination_messages
                    ADD CONSTRAINT office_coordination_sender_office_check
                        CHECK (sender_office IN ('registrar', 'guidance')),
                    ADD CONSTRAINT office_coordination_sequence_check
                        CHECK (sequence >= 1),
                    ADD CONSTRAINT office_coordination_sender_name_check
                        CHECK (char_length(trim(sender_name)) > 0)
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                ALTER TABLE office_coordination_reads
                    ADD CONSTRAINT office_coordination_read_sequence_check
                        CHECK (last_read_sequence >= 0)
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION nexiam_office_coordination_message_immutable()
                RETURNS trigger
                LANGUAGE plpgsql
                AS $function$
                BEGIN
                    RAISE EXCEPTION USING
                        ERRCODE = '55000',
                        MESSAGE = 'Office coordination messages are immutable';
                    RETURN NEW;
                END;
                $function$
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_message_immutable_guard
                BEFORE UPDATE OR DELETE ON office_coordination_messages
                FOR EACH ROW EXECUTE FUNCTION nexiam_office_coordination_message_immutable()
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION nexiam_office_coordination_conversation_preserved()
                RETURNS trigger
                LANGUAGE plpgsql
                AS $function$
                BEGIN
                    RAISE EXCEPTION USING
                        ERRCODE = '55000',
                        MESSAGE = 'Office coordination conversations are retained';
                    RETURN OLD;
                END;
                $function$
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_conversation_preserved_guard
                BEFORE DELETE ON office_coordination_conversations
                FOR EACH ROW EXECUTE FUNCTION nexiam_office_coordination_conversation_preserved()
            SQL);
        } elseif ($driver === 'sqlite') {
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_context_insert_guard
                BEFORE INSERT ON office_coordination_conversations
                WHEN (NEW.admission_attempt_id IS NOT NULL AND NEW.consultation_session_id IS NOT NULL)
                    OR (NEW.admission_attempt_id IS NOT NULL AND NEW.applicant_office_inquiry_id IS NOT NULL)
                    OR (NEW.consultation_session_id IS NOT NULL AND NEW.applicant_office_inquiry_id IS NOT NULL)
                BEGIN SELECT RAISE(ABORT, 'Office coordination accepts at most one context reference'); END
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_context_update_guard
                BEFORE UPDATE ON office_coordination_conversations
                WHEN (NEW.admission_attempt_id IS NOT NULL AND NEW.consultation_session_id IS NOT NULL)
                    OR (NEW.admission_attempt_id IS NOT NULL AND NEW.applicant_office_inquiry_id IS NOT NULL)
                    OR (NEW.consultation_session_id IS NOT NULL AND NEW.applicant_office_inquiry_id IS NOT NULL)
                BEGIN SELECT RAISE(ABORT, 'Office coordination accepts at most one context reference'); END
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_message_immutable_update_guard
                BEFORE UPDATE ON office_coordination_messages
                BEGIN SELECT RAISE(ABORT, 'Office coordination messages are immutable'); END
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_message_immutable_delete_guard
                BEFORE DELETE ON office_coordination_messages
                BEGIN SELECT RAISE(ABORT, 'Office coordination messages are immutable'); END
            SQL);
            Schema::getConnection()->statement(<<<'SQL'
                CREATE TRIGGER office_coordination_conversation_preserved_guard
                BEFORE DELETE ON office_coordination_conversations
                BEGIN SELECT RAISE(ABORT, 'Office coordination conversations are retained'); END
            SQL);
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_message_immutable_guard ON office_coordination_messages');
            Schema::getConnection()->statement('DROP FUNCTION IF EXISTS nexiam_office_coordination_message_immutable()');
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_conversation_preserved_guard ON office_coordination_conversations');
            Schema::getConnection()->statement('DROP FUNCTION IF EXISTS nexiam_office_coordination_conversation_preserved()');
        } elseif ($driver === 'sqlite') {
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_context_insert_guard');
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_context_update_guard');
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_message_immutable_update_guard');
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_message_immutable_delete_guard');
            Schema::getConnection()->statement('DROP TRIGGER IF EXISTS office_coordination_conversation_preserved_guard');
        }

        Schema::dropIfExists('office_coordination_reads');
        Schema::dropIfExists('office_coordination_messages');
        Schema::dropIfExists('office_coordination_command_receipts');
        Schema::dropIfExists('office_coordination_conversations');
    }
};

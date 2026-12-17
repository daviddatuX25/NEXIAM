<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Admission\Actions\IssueApplicantAccessChallenge;
use App\Admission\Actions\OpenApplicantSupportConversation;
use App\Admission\Actions\OpenProgramGovernanceDiscussion;
use App\Admission\Actions\SendAdmissionSupportMessage;
use App\Admission\Actions\SendProgramGovernanceMessage;
use App\Admission\Support\ApplicantAccessKey;
use App\Admission\Support\NormalizedIdentityKey;
use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Actions\ResolveOfficeCoordination;
use App\Communications\OfficeCoordination\Actions\SendOfficeCoordinationMessage;
use App\Communications\OfficeCoordination\Actions\StartOfficeCoordination;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Admission\ProgramFollowUp;
use App\Models\Admission\ProgramGovernanceThread;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class CommunicationsSupportDemoSeeder extends Seeder
{
    public const CASE_EMAIL = 'applicant.communications-case@nexiam.test';

    public const CASE_ACCESS_KEY = 'C7MK-7K9A';

    public const CASE_BIRTHDATE = '2004-05-15';

    public function run(): void
    {
        if (! app()->runningInConsole() || ! app()->environment(['local', 'testing'])
            || DB::connection()->getDriverName() !== 'pgsql'
            || DB::connection()->getDatabaseName() !== 'nexiam_communications_proof'
            || config('database.connections.pgsql.host') !== 'communications-proof-postgres') {
            throw new RuntimeException('This demo is restricted to the dedicated communications-proof Compose PostgreSQL database.');
        }

        if (! Institution::query()->where('code', 'SYN-INST-001')->exists()) {
            $this->callWith(DatabaseSeeder::class, ['seeders' => DatabaseSeeder::testSeeders()]);
        }
        $this->call([
            PublicIntakeConsentDemoSeeder::class,
            PublicPoliciesDemoSeeder::class,
            KnowledgeGovernanceDemoSeeder::class,
            ApplicantOfficeInquiryDemoSeeder::class,
        ]);

        $registrar = User::query()->where('email', ApplicantOfficeInquiryDemoSeeder::REGISTRAR_EMAIL)->firstOrFail();
        $guidance = User::query()->where('email', ApplicantOfficeInquiryDemoSeeder::GUIDANCE_EMAIL)->firstOrFail();
        $session = app('session')->driver();
        request()->setLaravelSession($session);
        $session->start();
        $previousActor = Auth::user();
        $previousData = $session->all();

        try {
            $this->asStaff($registrar);
            $open = app(StartOfficeCoordination::class)->handle($registrar, [
                'subject' => 'Synthetic Registrar–Guidance handoff',
                'body' => 'Synthetic only: please confirm which office should answer general assessment scheduling questions. No applicant transcript is included.',
                'idempotency_key' => 'f0b7e276-4039-47e1-a428-3bbc88bde001',
            ]);
            $this->asStaff($guidance);
            app(SendOfficeCoordinationMessage::class)->handle($guidance, (string) $open['conversation']->getKey(), [
                'body' => 'Synthetic only: Guidance handles assessment scheduling questions; Registrar continues to handle application document questions.',
                'idempotency_key' => 'f0b7e276-4039-47e1-a428-3bbc88bde002',
            ]);
            $this->asStaff($registrar);
            $resolved = app(StartOfficeCoordination::class)->handle($registrar, [
                'subject' => 'Synthetic resolved coordination example',
                'body' => 'Synthetic only: the office handoff is complete. Reopen this topic explicitly to continue the discussion.',
                'idempotency_key' => 'f0b7e276-4039-47e1-a428-3bbc88bde003',
            ]);
            if (! $resolved['replayed']) {
                app(ResolveOfficeCoordination::class)->handle($registrar, (string) $resolved['conversation']->getKey(), [
                    'expected_version' => $resolved['conversation']->version,
                    'idempotency_key' => 'f0b7e276-4039-47e1-a428-3bbc88bde004',
                ]);
            }
        } finally {
            $session->replace($previousData);
            if ($previousActor === null) {
                Auth::guard('web')->forgetUser();
            } else {
                Auth::guard('web')->setUser($previousActor);
            }
        }

        $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $program = Program::query()->where('code', 'BSIT')->where('is_active', true)->firstOrFail();
        $cycle = AcademicCycle::query()->where('institution_id', $program->institution_id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
        $thread = app(OpenProgramGovernanceDiscussion::class)->handle($counselor, $program, $cycle,
            ProgramGovernanceThread::TOPIC_BENCHMARK, 'Synthetic BSIT benchmark discussion', 'communications-demo-benchmark-thread');
        if ($thread->status === ProgramGovernanceThread::STATUS_OPEN && $thread->messages()->doesntExist()) {
            app(SendProgramGovernanceMessage::class)->handle($thread, $counselor, $program, $cycle,
                'Synthetic only: discuss this program benchmark here. A message does not change the approved benchmark.', 'communications-demo-benchmark-message');
        }
        $this->seedRetainedCase($counselor, $program, $cycle);

        $this->command?->info('Communications demo ready in the isolated proof database; existing demo conversations and decisions were retained.');
    }

    private function seedRetainedCase(User $guidance, Program $program, AcademicCycle $cycle): void
    {
        $existing = AdmissionAttempt::query()->where('reference_code', 'SYN-COMMS-CASE-001')->first();
        if ($existing !== null) {
            if ((int) $existing->institution_id !== (int) $program->institution_id
                || (int) $existing->academic_cycle_id !== (int) $cycle->id
                || ($existing->payload['source'] ?? null) !== self::class
                || $existing->identity?->email !== self::CASE_EMAIL) {
                throw new RuntimeException('The owned retained-case demo identity changed; no record was adopted or reset.');
            }

            return;
        }

        DB::transaction(function () use ($guidance, $program, $cycle): void {
            $identity = ApplicantIdentity::query()->create([
                'institution_id' => $program->institution_id,
                'normalized_key' => NormalizedIdentityKey::make('Synthetic', 'Communications Case', self::CASE_BIRTHDATE, 'female'),
                'first_name' => 'Synthetic', 'last_name' => 'Communications Case',
                'birthdate' => self::CASE_BIRTHDATE, 'sex' => 'female', 'email' => self::CASE_EMAIL,
            ]);
            $window = ApplicationWindow::query()->where('academic_cycle_id', $cycle->id)
                ->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
            $attempt = AdmissionAttempt::query()->create([
                'institution_id' => $program->institution_id, 'academic_cycle_id' => $cycle->id,
                'application_window_id' => $window->id, 'applicant_identity_id' => $identity->id,
                'reference_code' => 'SYN-COMMS-CASE-001', 'status' => AdmissionAttempt::STATUS_ACCEPTED,
                'accepted_at' => now(), 'applicant_type' => 'new', 'contact_email' => self::CASE_EMAIL,
                'program_preference_1_code' => $program->code,
                'payload' => ['synthetic_demo' => true, 'source' => self::class, 'retained_case_messaging_prerequisite' => true],
            ]);
            ProgramFollowUp::query()->create([
                'admission_attempt_id' => $attempt->id, 'program_id' => $program->id, 'program_pool_id' => null,
                'opened_by_user_id' => $guidance->id, 'status' => ProgramFollowUp::STATUS_OPEN,
                'reason' => 'Synthetic retained case for messaging only; no examination result or placement decision is asserted.',
                'idempotency_key' => 'f0b7e276-4039-47e1-a428-3bbc88bde006', 'version' => 1, 'opened_at' => now(), 'created_at' => now(),
            ]);
            app(IssueApplicantAccessChallenge::class)->handle($identity, $attempt,
                ApplicantAccessKey::hash(self::CASE_ACCESS_KEY), 'access_key', 'communications-proof-case-access');
            $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle(self::CASE_ACCESS_KEY, self::CASE_BIRTHDATE);
            $applicant->givePermissionTo([CapabilityCatalog::APPLICANT_OFFICE_INQUIRY_USE, CapabilityCatalog::RECORD_THREAD_PARTICIPATE]);
            app(SendAdmissionSupportMessage::class)->openInternalThread(
                $attempt, (int) $program->id, 'Synthetic retained applicant case',
                'Synthetic staff-only messaging example. This discussion does not create an examination result, consultation or placement decision.',
                $guidance, 'f0b7e276-4039-47e1-a428-3bbc88bde005');
            $head = User::query()->where('email', 'bsit.head@nexiam.test')->firstOrFail();
            app(OpenApplicantSupportConversation::class)->handle(
                $attempt, (int) $program->id, 'Synthetic applicant-visible program support',
                'Synthetic program-support example. The applicant can read this thread; it is separate from the private Guidance case discussion.',
                $head, 'f0b7e276-4039-47e1-a428-3bbc88bde007');
        });
    }

    private function asStaff(User $actor): void
    {
        Auth::guard('web')->setUser($actor);
        session()->put([
            'auth.surface' => 'staff',
            'auth.session_version' => (int) $actor->authenticationState->session_version,
            'auth.staff_inactivity_generation' => (string) Str::uuid(),
        ]);
    }
}

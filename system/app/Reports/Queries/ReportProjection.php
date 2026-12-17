<?php

namespace App\Reports\Queries;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Support\QuotaReservation;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\Services\DocumentThumbnailService;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Assessment\ScoreRecord;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\Foundation\ProgramQuota;
use App\Models\Release\ResultDocument;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ReportProjection
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function for(
        User $user,
        ?int $cycleId = null,
        ?string $departmentCode = null,
        ?string $programCode = null,
    ): array {
        $scope = $user->actorScope();
        $institutionId = $scope->institutionId;
        $assignedCodes = $scope->programCodes;

        $canRegistrar = $this->authorizer->allows($user, CapabilityCatalog::REGISTRAR_REPORTS_VIEW);
        $canGuidance = $this->authorizer->allows($user, CapabilityCatalog::GUIDANCE_REPORTS_VIEW);
        $canExecutive = $this->authorizer->allows($user, CapabilityCatalog::EXECUTIVE_DASHBOARD_VIEW);
        $canProgramHead = $this->authorizer->allows($user, CapabilityCatalog::PROGRAM_HEAD_VIEW);
        $isGlobalScope = $canRegistrar || $canGuidance || $canExecutive;

        $cycles = AcademicCycle::query()
            ->when($institutionId !== null, fn (Builder $q) => $q->where('institution_id', $institutionId))
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $selectedCycle = $cycleId !== null
            ? $cycles->firstWhere('id', $cycleId)
            : ($cycles->firstWhere('is_active', true) ?? $cycles->first());

        $effectiveCycleId = $selectedCycle?->id;
        $requiresAcceptance = $selectedCycle?->primaryWindow()?->requiresAcceptanceForExamScheduling() ?? true;

        $authorizedPrograms = Program::query()
            ->active()
            ->with('department:id,code,name')
            ->when($institutionId !== null, fn (Builder $q) => $q->where('institution_id', $institutionId))
            ->when(! $isGlobalScope, fn (Builder $q) => $q->whereIn('code', $assignedCodes ?: ['__none__']))
            ->orderBy('code')
            ->get();

        $normalizedDept = $departmentCode !== null && trim($departmentCode) !== '' ? trim($departmentCode) : null;
        $normalizedProgram = $programCode !== null && trim($programCode) !== '' ? trim($programCode) : null;

        $scopedProgramCodes = null;
        if (! $isGlobalScope || $normalizedDept !== null || $normalizedProgram !== null) {
            $filtered = $authorizedPrograms
                ->when($normalizedDept !== null, fn (Collection $col) => $col->filter(
                    fn (Program $p) => ($p->department?->code ?? 'General') === $normalizedDept
                ))
                ->when($normalizedProgram !== null, fn (Collection $col) => $col->filter(
                    fn (Program $p) => $p->code === $normalizedProgram
                ))
                ->pluck('code')
                ->values()
                ->all();

            $scopedProgramCodes = $filtered !== [] ? $filtered : ['__none__'];
        }

        $attemptsScope = $this->scopedAttemptsQuery($effectiveCycleId, $institutionId, $scopedProgramCodes);

        return [
            'as_of' => now()->toIso8601String(),
            'cycles' => $cycles->map(fn (AcademicCycle $c) => [
                'id' => $c->id,
                'name' => $c->staffLabel(),
                'code' => $c->code,
                'is_active' => (bool) $c->is_active,
            ])->values()->all(),
            'selected_cycle_id' => $effectiveCycleId,
            'selected_department_code' => $normalizedDept,
            'selected_program_code' => $normalizedProgram,
            'cycle_policy' => [
                'exam_scheduling_requires_acceptance' => $requiresAcceptance,
                'direct_to_exam_enabled' => ! $requiresAcceptance,
            ],
            'can_registrar' => $canRegistrar || $canExecutive,
            'can_guidance' => $canGuidance || $canExecutive,
            'can_admin' => $canExecutive || $this->authorizer->allows($user, CapabilityCatalog::SETUP_INSTITUTION_MANAGE),
            'can_program_head' => $canProgramHead || $canExecutive,
            'can_manage_templates' => DocumentSurfaceRegistry::canAuthorSurface($this->authorizer, $user, 'custom_document'),
            'template_hub_url' => '/setup/report-templates',
            'custom_template_create_url' => '/setup/document-templates/custom_document/create',
            'pipeline' => $this->getPipelineDistribution($attemptsScope, $requiresAcceptance),
            'demographics' => [
                'sex' => $this->getSexDistribution($attemptsScope),
                'age' => $this->getAgeDistribution($attemptsScope),
                'strands' => $this->getStrandDistribution($attemptsScope),
                'applicant_types' => $this->getApplicantTypeDistribution($attemptsScope),
                'equity' => $this->getEquityDistribution($attemptsScope),
                'top_feeders' => $this->getFeederSchoolDistribution($attemptsScope),
                'top_locations' => $this->getLocationDistribution($attemptsScope),
            ],
            'analytics' => $this->getInteractiveAnalytics(
                $authorizedPrograms,
                $attemptsScope,
                $effectiveCycleId,
                $institutionId,
                $isGlobalScope,
                $canGuidance || $canExecutive,
                $normalizedDept,
                $normalizedProgram,
                $scopedProgramCodes !== null,
            ),
            'custom_templates' => $this->customHubTemplatesPayload($user),
            'registrar_reports' => [
                $this->reportCatalogItem($user, 'course-quota-qualifiers', 'Course Quota Qualifiers', 'Qualified applicants ranked against each program quota with reservation fill rates.', 'registrar', 'course_quota_qualifiers'),
                $this->reportCatalogItem($user, 'applications-census', 'Applications Summary Census', 'Complete applicant register with personal biographical data, senior high strand, GWA, and final status.', 'registrar', 'applications_census'),
                $this->reportCatalogItem($user, 'feeder-school-origin', 'Feeder High School & Geographic Origin Census', 'Feeder high school distribution, municipality census, and regional geographic concentration.', 'registrar', 'feeder_high_school_origin'),
                $this->reportCatalogItem($user, 'daily-admissions-logbook', 'Daily Admissions Counter Logbook', 'Daily F2F intake and receiving logbook of applicants reporting with physical document requirements.', 'registrar', 'daily_admissions_logbook'),
            ],
            'guidance_reports' => [
                $this->reportCatalogItem($user, 'passing-report', 'Passing Candidates Census', 'Official institutional roster of examinees meeting composite qualification cut-offs with summary pass-rate and stanine bands.', 'guidance', 'passing_report'),
                $this->reportCatalogItem($user, 'exam-attendance', 'Exam Attendance & Absenteeism', 'Session-by-session breakdown of registered, present, and no-show candidates with venue details.', 'guidance', 'exam_attendance'),
                $this->reportCatalogItem($user, 'room-utilization', 'Room Capacity & Venue Utilization', 'Seating capacity fill rate, room occupancy, and schedule efficiency per campus room.', 'guidance', 'room_utilization'),
                $this->reportCatalogItem($user, 'score-distribution', 'Score & Stanine Distribution', 'Mean, median, and percentile bands across all tested aptitude subtests.', 'guidance', 'score_distribution'),
                $this->reportCatalogItem($user, 'session-attendance-sheet', 'Exam Session Attendance Logbook', 'Official examinee seating and attendance verification sheet for Test Administrators per exam batch.', 'guidance', 'session_attendance_sheet'),
            ],
            'admin_reports' => [
                $this->reportCatalogItem($user, 'institutional-executive-summary', 'Institutional Executive & Quota Summary', 'Official institutional capacity fill rate, university-wide quota utilization, and candidate qualification totals.', 'admin', 'institutional_executive_summary'),
                $this->reportCatalogItem($user, 'staff-accomplishment-report', 'Universal Staff Accomplishment & Activity Audit', 'Operational milestone audit tracking applications verified, exam sessions conducted, answer sheets scored, and clearances confirmed.', 'admin', 'staff_accomplishment_report'),
                $this->reportCatalogItem($user, 'campus-venue-capacity-audit', 'Campus Venue Capacity & Utilization Audit', 'Institution-wide examination venue efficiency, room slot utilization, and seat occupancy audit.', 'admin', 'room_utilization'),
            ],
            'program_reports' => [
                $this->reportCatalogItem($user, 'college-program-quota-summary', 'College Program Quota & Enrollment Summary', 'College and department level breakdown of approved program quotas, 1st-choice demand, placed candidates, and open slots.', 'program', 'college_program_quota_summary'),
                $this->reportCatalogItem($user, 'course-quota-qualifiers', 'Own-Program Quota Qualifiers', 'Pre-enrollment qualified applicants ranked against program quotas with reservation fill rates.', 'program', 'course_quota_qualifiers'),
            ],
        ];
    }

    /**
     * @param  list<string>|null  $programCodes
     * @return Builder<AdmissionAttempt>
     */
    private function scopedAttemptsQuery(?int $cycleId, ?int $institutionId, ?array $programCodes): Builder
    {
        return AdmissionAttempt::query()
            ->forPracticeSet(null)
            ->when($cycleId !== null, fn (Builder $q) => $q->where('admission_attempts.academic_cycle_id', $cycleId))
            ->when($institutionId !== null, fn (Builder $q) => $q->where('admission_attempts.institution_id', $institutionId))
            ->when($programCodes !== null, function (Builder $q) use ($programCodes): void {
                $q->where(function (Builder $inner) use ($programCodes): void {
                    $inner->whereIn('admission_attempts.program_preference_1_code', $programCodes)
                        ->orWhereIn('admission_attempts.preferred_program_code', $programCodes);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function reportCatalogItem(
        User $user,
        string $type,
        string $title,
        string $description,
        string $domain,
        string $surfaceKey,
    ): array {
        $templates = $this->activeTemplatesPayload($surfaceKey);

        return [
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'domain' => $domain,
            'surface_key' => $surfaceKey,
            'can_configure_template' => DocumentSurfaceRegistry::canAuthorSurface($this->authorizer, $user, $surfaceKey),
            'active_template' => $templates[0] ?? null,
            'templates' => $templates,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activeTemplatesPayload(string $surfaceKey): array
    {
        $templates = ReportTemplate::query()
            ->where('surface_key', $surfaceKey)
            ->where('is_active', true)
            ->latest('id')
            ->get();

        return $templates
            ->map(fn (ReportTemplate $template): array => $this->formatTemplatePayload($template, $surfaceKey))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function customHubTemplatesPayload(User $user): array
    {
        if (! DocumentSurfaceRegistry::canViewSurface($this->authorizer, $user, 'custom_document')) {
            return [];
        }

        $office = $user->actorScope()->office;

        return ReportTemplate::query()
            ->where('surface_key', 'custom_document')
            ->where('is_active', true)
            ->when($office !== null && $office !== '' && ! $this->authorizer->allows($user, CapabilityCatalog::EXECUTIVE_DASHBOARD_VIEW), function (Builder $q) use ($office): void {
                $q->where(function (Builder $inner) use ($office): void {
                    $inner->whereNull('office')->orWhere('office', $office);
                });
            })
            ->latest('id')
            ->get()
            ->filter(function (ReportTemplate $template): bool {
                $slots = $template->mounted_slots;

                return ! is_array($slots) || $slots === [] || in_array('analytics_reports_hub', $slots, true);
            })
            ->map(fn (ReportTemplate $template): array => array_merge(
                $this->formatTemplatePayload($template, 'custom_document'),
                [
                    'office' => $template->office,
                    'custom_group' => $template->custom_group,
                    'mounted_slots' => $template->mounted_slots ?? ['analytics_reports_hub'],
                    'edit_url' => route('setup.report-templates.edit', [
                        'surface' => 'custom_document',
                        'reportTemplate' => $template->id,
                    ]),
                ]
            ))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTemplatePayload(ReportTemplate $template, string $surfaceKey): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'surface_key' => $template->surface_key ?? $surfaceKey,
            'grain' => $template->grain ?? 'cycle_program',
            'pack_title' => $template->name,
            'surface_title' => $template->name,
            'mode' => $template->mode,
            'paper_size' => $template->paper_size,
            'orientation' => $template->orientation,
            'builder_json' => $template->builder_json,
            'updated_at' => $template->updated_at,
            'thumbnail_url' => route('setup.report-templates.thumbnail', [
                'surface' => $surfaceKey,
                'reportTemplate' => $template->id,
            ]).'?v='.app(DocumentThumbnailService::class)->fingerprint($template->sourceChecksum()),
        ];
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{label: string, value: int, color: string, status: string}>
     */
    private function getPipelineDistribution(Builder $attemptsScope, bool $requiresAcceptance = true): array
    {
        $counts = (clone $attemptsScope)
            ->select('admission_attempts.status', DB::raw('COUNT(*) as total'))
            ->groupBy('admission_attempts.status')
            ->pluck('total', 'status')
            ->all();

        $meta = [
            'accepted' => ['label' => 'Verified / Accepted', 'color' => '#116847'],
            'pending' => [
                'label' => $requiresAcceptance ? 'Pending Review' : 'Direct-to-Exam (Docs Unverified)',
                'color' => '#185b94',
            ],
            'needs_correction' => ['label' => 'Needs Correction', 'color' => '#b45309'],
            'dismissed' => ['label' => 'Dismissed', 'color' => '#8d1b2e'],
            'archived' => ['label' => 'Archived', 'color' => '#64748b'],
        ];

        $out = [];
        foreach ($meta as $status => $cfg) {
            if (! isset($counts[$status]) || (int) $counts[$status] === 0) {
                continue;
            }
            $out[] = [
                'status' => $status,
                'label' => $cfg['label'],
                'value' => (int) $counts[$status],
                'color' => $cfg['color'],
            ];
            unset($counts[$status]);
        }

        foreach ($counts as $st => $cnt) {
            $out[] = [
                'status' => (string) $st,
                'label' => ucfirst(str_replace('_', ' ', (string) $st)),
                'value' => (int) $cnt,
                'color' => '#64748b',
            ];
        }

        return $out;
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{label: string, value: int, color: string}>
     */
    private function getSexDistribution(Builder $attemptsScope): array
    {
        $counts = (clone $attemptsScope)
            ->join('applicant_identities', 'admission_attempts.applicant_identity_id', '=', 'applicant_identities.id')
            ->select('applicant_identities.sex', DB::raw('COUNT(*) as total'))
            ->groupBy('applicant_identities.sex')
            ->pluck('total', 'applicant_identities.sex')
            ->all();

        return [
            ['label' => 'Female', 'value' => (int) ($counts['female'] ?? 0), 'color' => '#8d1b2e'],
            ['label' => 'Male', 'value' => (int) ($counts['male'] ?? 0), 'color' => '#116847'],
            ['label' => 'Unspecified', 'value' => (int) ($counts['unspecified'] ?? 0) + (int) ($counts[''] ?? 0), 'color' => '#94a3b8'],
        ];
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{label: string, value: int, color: string}>
     */
    private function getAgeDistribution(Builder $attemptsScope): array
    {
        $birthdates = (clone $attemptsScope)
            ->join('applicant_identities', 'admission_attempts.applicant_identity_id', '=', 'applicant_identities.id')
            ->whereNotNull('applicant_identities.birthdate')
            ->pluck('applicant_identities.birthdate');

        $under18 = 0;
        $age18to20 = 0;
        $age21to23 = 0;
        $age24plus = 0;

        foreach ($birthdates as $bdate) {
            $age = Carbon::parse($bdate)->age;
            if ($age < 18) {
                $under18++;
            } elseif ($age <= 20) {
                $age18to20++;
            } elseif ($age <= 23) {
                $age21to23++;
            } else {
                $age24plus++;
            }
        }

        return [
            ['label' => '< 18', 'value' => $under18, 'color' => '#185b94'],
            ['label' => '18–20', 'value' => $age18to20, 'color' => '#116847'],
            ['label' => '21–23', 'value' => $age21to23, 'color' => '#b45309'],
            ['label' => '24+', 'value' => $age24plus, 'color' => '#8d1b2e'],
        ];
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{label: string, value: int, color: string}>
     */
    private function getStrandDistribution(Builder $attemptsScope): array
    {
        $counts = (clone $attemptsScope)
            ->whereNotNull('strand')
            ->where('strand', '!=', '')
            ->select('strand', DB::raw('COUNT(*) as total'))
            ->groupBy('strand')
            ->orderByDesc('total')
            ->pluck('total', 'strand')
            ->all();

        $palette = ['#116847', '#8d1b2e', '#185b94', '#b45309', '#0f766e', '#64748b'];
        $out = [];
        $idx = 0;
        foreach ($counts as $strand => $total) {
            $out[] = [
                'label' => strtoupper(trim((string) $strand)),
                'value' => (int) $total,
                'color' => $palette[$idx % count($palette)],
            ];
            $idx++;
        }

        return $out;
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{key: string, label: string, value: int, color: string}>
     */
    private function getApplicantTypeDistribution(Builder $attemptsScope): array
    {
        $counts = (clone $attemptsScope)
            ->select('admission_attempts.applicant_type', DB::raw('COUNT(*) as total'))
            ->groupBy('admission_attempts.applicant_type')
            ->orderByDesc('total')
            ->pluck('total', 'applicant_type')
            ->all();

        $labels = [
            'new' => ['New Freshman', '#116847'],
            'freshman' => ['New Freshman', '#116847'],
            'transferee' => ['Transferee', '#185b94'],
            'als' => ['ALS Graduate', '#b45309'],
            'second_courser' => ['Second Courser', '#8d1b2e'],
            'returnee' => ['Returnee', '#0f766e'],
        ];

        $out = [];
        foreach ($counts as $type => $total) {
            $key = strtolower(trim((string) $type));
            if ($key === '') {
                continue;
            }
            [$label, $color] = $labels[$key] ?? [ucwords(str_replace('_', ' ', $key)), '#64748b'];
            $out[] = [
                'key' => $key,
                'label' => $label,
                'value' => (int) $total,
                'color' => $color,
            ];
        }

        return $out;
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{key: string, label: string, value: int, color: string}>
     */
    private function getEquityDistribution(Builder $attemptsScope): array
    {
        $yes = ApplicantStatusDeclarationResponse::Yes->value;

        return [
            [
                'key' => 'indigenous_peoples',
                'label' => 'Indigenous Peoples (IP)',
                'value' => (clone $attemptsScope)->where('indigenous_peoples_status', $yes)->count(),
                'color' => '#116847',
            ],
            [
                'key' => 'pwd',
                'label' => 'Persons with Disability',
                'value' => (clone $attemptsScope)->where('pwd_status', $yes)->count(),
                'color' => '#185b94',
            ],
            [
                'key' => 'solo_parent',
                'label' => 'Solo Parent / Dependent',
                'value' => (clone $attemptsScope)->where('solo_parent_status', $yes)->count(),
                'color' => '#b45309',
            ],
            [
                'key' => 'four_ps',
                'label' => '4Ps Beneficiary',
                'value' => (clone $attemptsScope)->where('four_ps_status', $yes)->count(),
                'color' => '#8d1b2e',
            ],
        ];
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{school_name: string, city: string, province: string, applicant_count: int, accepted_count: int, conversion_percent: float}>
     */
    private function getFeederSchoolDistribution(Builder $attemptsScope): array
    {
        $rows = (clone $attemptsScope)
            ->whereNotNull('last_school_enrolled')
            ->where('last_school_enrolled', '!=', '')
            ->select([
                'last_school_enrolled',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted_total"),
                DB::raw('MAX(city) as sample_city'),
                DB::raw('MAX(province) as sample_province'),
            ])
            ->groupBy('last_school_enrolled')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return $rows->map(function (object $row): array {
            $count = (int) $row->total;
            $accepted = (int) $row->accepted_total;

            return [
                'school_name' => (string) $row->last_school_enrolled,
                'city' => (string) ($row->sample_city ?? ''),
                'province' => (string) ($row->sample_province ?? ''),
                'applicant_count' => $count,
                'accepted_count' => $accepted,
                'conversion_percent' => $count > 0 ? round(($accepted / $count) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @param  Builder<AdmissionAttempt>  $attemptsScope
     * @return list<array{label: string, province: string, value: int, percent: float}>
     */
    private function getLocationDistribution(Builder $attemptsScope): array
    {
        $total = (clone $attemptsScope)->count();
        $rows = (clone $attemptsScope)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->select([
                'city',
                DB::raw('MAX(province) as sample_province'),
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('city')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return $rows->map(function (object $row) use ($total): array {
            $count = (int) $row->total;

            return [
                'label' => (string) $row->city,
                'province' => (string) ($row->sample_province ?? ''),
                'value' => $count,
                'percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Program>  $programs
     * @param  Builder<AdmissionAttempt>  $scopedAttemptsQuery
     * @return array<string, mixed>
     */
    private function getInteractiveAnalytics(
        Collection $programs,
        Builder $scopedAttemptsQuery,
        ?int $cycleId,
        ?int $institutionId,
        bool $isGlobalScope,
        bool $canViewAssessmentAnalytics,
        ?string $selectedDepartmentCode,
        ?string $selectedProgramCode,
        bool $hasExplicitProgramFilter,
    ): array {
        $quotas = $cycleId !== null
            ? ProgramQuota::query()->where('academic_cycle_id', $cycleId)->get()->keyBy('program_id')
            : collect();

        $allAttemptsScope = AdmissionAttempt::query()
            ->forPracticeSet(null)
            ->when($cycleId !== null, fn (Builder $q) => $q->where('academic_cycle_id', $cycleId))
            ->when($institutionId !== null, fn (Builder $q) => $q->where('institution_id', $institutionId));

        $firstChoiceExpr = "COALESCE(NULLIF(program_preference_1_code, ''), preferred_program_code)";

        $firstChoiceByProgram = (clone $allAttemptsScope)
            ->whereRaw("{$firstChoiceExpr} IS NOT NULL AND {$firstChoiceExpr} != ''")
            ->select(DB::raw("{$firstChoiceExpr} as choice_code"), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw($firstChoiceExpr))
            ->pluck('total', 'choice_code')
            ->all();

        $secondChoiceByProgram = (clone $allAttemptsScope)
            ->whereNotNull('program_preference_2_code')
            ->where('program_preference_2_code', '!=', '')
            ->select('program_preference_2_code', DB::raw('COUNT(*) as total'))
            ->groupBy('program_preference_2_code')
            ->pluck('total', 'program_preference_2_code')
            ->all();

        $programIds = $programs->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $committedMap = ($cycleId !== null && $programIds !== [])
            ? QuotaReservation::batchCommittedForCycle($cycleId, $programIds)
            : [];

        $palette = ['#116847', '#8d1b2e', '#185b94', '#b45309', '#0f766e', '#0369a1', '#7c2d12', '#334155'];
        $programRows = [];
        $deptGroups = [];

        $quotaSummary = [
            'total_quota' => 0,
            'total_placed' => 0,
            'total_first_choice' => 0,
            'total_second_choice' => 0,
            'total_all_choices' => 0,
            'total_open_slots' => 0,
            'total_over_quota' => 0,
            'total_demand_overflow' => 0,
            'programs_count' => 0,
            'at_max_count' => 0,
            'over_quota_count' => 0,
            'oversubscribed_count' => 0,
            'near_max_count' => 0,
            'open_count' => 0,
            'unconfigured_count' => 0,
        ];

        foreach ($programs as $idx => $program) {
            $quotaRow = $quotas->get($program->id);
            $quotaConfigured = $quotaRow !== null;
            $planned = $quotaRow ? (int) $quotaRow->slots : 90;
            $first = (int) ($firstChoiceByProgram[$program->code] ?? 0);
            $second = (int) ($secondChoiceByProgram[$program->code] ?? 0);
            $totalChoices = $first + $second;
            $placed = (int) ($committedMap[(int) $program->id] ?? 0);
            $netShift = $placed - $first;
            $openSlots = max(0, $planned - $placed);
            $quotaExcess = max(0, $placed - $planned);
            $demandOverflow = $first - $planned;
            $totalChoiceOverflow = $totalChoices - $planned;

            $utilizationPct = $planned > 0 ? round(($placed / $planned) * 100, 1) : 0.0;
            $demandPct = $planned > 0 ? round(($first / $planned) * 100, 1) : 0.0;
            $totalChoicePct = $planned > 0 ? round(($totalChoices / $planned) * 100, 1) : 0.0;

            $capacityStatus = match (true) {
                $planned > 0 && $placed > $planned => 'over_quota',
                $planned > 0 && $placed === $planned => 'at_max',
                $planned > 0 && ($placed / $planned) >= 0.85 => 'near_max',
                default => 'open',
            };

            $deptCode = $program->department?->code ?? 'General';
            $deptName = $program->department?->name ?? 'General Academic Programs';
            $color = $palette[$idx % count($palette)];

            $programRows[] = [
                'code' => (string) $program->code,
                'name' => (string) $program->name,
                'department_code' => (string) $deptCode,
                'department_name' => (string) $deptName,
                'quota_configured' => $quotaConfigured,
                'planned_quota' => $planned,
                'open_slots' => $openSlots,
                'quota_excess' => $quotaExcess,
                'first_choice_demand' => $first,
                'second_choice_demand' => $second,
                'total_choice_demand' => $totalChoices,
                'demand_overflow' => $demandOverflow,
                'total_choice_overflow' => $totalChoiceOverflow,
                'course_placed' => $placed,
                'net_shift' => $netShift,
                'utilization_percent' => $utilizationPct,
                'demand_percent' => $demandPct,
                'total_choice_percent' => $totalChoicePct,
                'pressure_ratio' => $planned > 0 ? round($first / $planned, 2) : 0.0,
                'capacity_status' => $capacityStatus,
                'color' => $color,
            ];

            if (! isset($deptGroups[$deptCode])) {
                $deptGroups[$deptCode] = [
                    'code' => (string) $deptCode,
                    'name' => (string) $deptName,
                    'planned_quota' => 0,
                    'first_choice_demand' => 0,
                    'total_choice_demand' => 0,
                    'course_placed' => 0,
                    'open_slots' => 0,
                    'quota_excess' => 0,
                    'program_count' => 0,
                    'color' => $palette[count($deptGroups) % count($palette)],
                ];
            }
            $deptGroups[$deptCode]['planned_quota'] += $planned;
            $deptGroups[$deptCode]['first_choice_demand'] += $first;
            $deptGroups[$deptCode]['total_choice_demand'] += $totalChoices;
            $deptGroups[$deptCode]['course_placed'] += $placed;
            $deptGroups[$deptCode]['open_slots'] += $openSlots;
            $deptGroups[$deptCode]['quota_excess'] += $quotaExcess;
            $deptGroups[$deptCode]['program_count']++;

            $quotaSummary['total_quota'] += $planned;
            $quotaSummary['total_placed'] += $placed;
            $quotaSummary['total_first_choice'] += $first;
            $quotaSummary['total_second_choice'] += $second;
            $quotaSummary['total_all_choices'] += $totalChoices;
            $quotaSummary['total_open_slots'] += $openSlots;
            $quotaSummary['total_over_quota'] += $quotaExcess;
            if ($demandOverflow > 0) {
                $quotaSummary['total_demand_overflow'] += $demandOverflow;
                $quotaSummary['oversubscribed_count']++;
            }
            $quotaSummary['programs_count']++;
            if (! $quotaConfigured) {
                $quotaSummary['unconfigured_count']++;
            }
            if ($capacityStatus === 'over_quota') {
                $quotaSummary['over_quota_count']++;
            } elseif ($capacityStatus === 'at_max') {
                $quotaSummary['at_max_count']++;
            } elseif ($capacityStatus === 'near_max') {
                $quotaSummary['near_max_count']++;
            } else {
                $quotaSummary['open_count']++;
            }
        }

        $quotaSummary['fill_percent'] = $quotaSummary['total_quota'] > 0
            ? round(($quotaSummary['total_placed'] / $quotaSummary['total_quota']) * 100, 1)
            : 0.0;
        $quotaSummary['demand_percent'] = $quotaSummary['total_quota'] > 0
            ? round(($quotaSummary['total_first_choice'] / $quotaSummary['total_quota']) * 100, 1)
            : 0.0;

        usort($programRows, function (array $a, array $b): int {
            $scoreA = ($a['quota_excess'] * 500) + (max(0, $a['demand_overflow']) * 50) + ($a['course_placed'] * 10) + $a['first_choice_demand'];
            $scoreB = ($b['quota_excess'] * 500) + (max(0, $b['demand_overflow']) * 50) + ($b['course_placed'] * 10) + $b['first_choice_demand'];
            if ($scoreA !== $scoreB) {
                return $scoreB <=> $scoreA;
            }

            return strcmp($a['code'], $b['code']);
        });

        $departments = array_values(array_map(function (array $d): array {
            $d['utilization_percent'] = $d['planned_quota'] > 0
                ? round(($d['course_placed'] / $d['planned_quota']) * 100, 1)
                : 0.0;
            $d['demand_percent'] = $d['planned_quota'] > 0
                ? round(($d['first_choice_demand'] / $d['planned_quota']) * 100, 1)
                : 0.0;
            $d['net_shift'] = $d['course_placed'] - $d['first_choice_demand'];

            return $d;
        }, $deptGroups));

        // Scoped Conversion Funnel + Executive KPIs
        $statusCounts = (clone $scopedAttemptsQuery)
            ->select('admission_attempts.status', DB::raw('COUNT(*) as total'))
            ->groupBy('admission_attempts.status')
            ->pluck('total', 'status')
            ->all();

        $totalApps = array_sum(array_map('intval', $statusCounts));
        $verifiedApps = (int) ($statusCounts[AdmissionAttempt::STATUS_ACCEPTED] ?? 0);
        $pendingApps = (int) ($statusCounts[AdmissionAttempt::STATUS_PENDING] ?? 0);
        $correctionApps = (int) ($statusCounts[AdmissionAttempt::STATUS_NEEDS_CORRECTION] ?? 0);
        $dismissedApps = (int) ($statusCounts[AdmissionAttempt::STATUS_DISMISSED] ?? 0);

        $scopedAttemptIds = (clone $scopedAttemptsQuery)->select('admission_attempts.id');

        if ($hasExplicitProgramFilter) {
            $scheduledCount = ExamAssignment::query()
                ->whereIn('admission_attempt_id', clone $scopedAttemptIds)
                ->distinct('admission_attempt_id')
                ->count('admission_attempt_id');
            $testedCount = ExamAttendanceRecord::query()
                ->where('outcome', 'present')
                ->whereHas('examAssignment', fn (Builder $q) => $q->whereIn('admission_attempt_id', clone $scopedAttemptIds))
                ->count();
            $releasedCount = ResultDocument::query()
                ->whereIn('admission_attempt_id', clone $scopedAttemptIds)
                ->distinct('admission_attempt_id')
                ->count('admission_attempt_id');
        } else {
            $scheduledCount = ExamAssignment::query()
                ->whereHas('examSession', function (Builder $sq) use ($cycleId, $institutionId): void {
                    $sq->forPracticeSet(null)
                        ->when($cycleId !== null, fn (Builder $q) => $q->where('academic_cycle_id', $cycleId))
                        ->when($institutionId !== null, fn (Builder $q) => $q->whereHas('academicCycle', fn (Builder $cq) => $cq->where('institution_id', $institutionId)));
                })
                ->count();
            $testedCount = ExamAttendanceRecord::query()
                ->where('outcome', 'present')
                ->whereHas('examAssignment.examSession', function (Builder $sq) use ($cycleId, $institutionId): void {
                    $sq->forPracticeSet(null)
                        ->when($cycleId !== null, fn (Builder $q) => $q->where('academic_cycle_id', $cycleId))
                        ->when($institutionId !== null, fn (Builder $q) => $q->whereHas('academicCycle', fn (Builder $cq) => $cq->where('institution_id', $institutionId)));
                })
                ->count();
            $releasedCount = ResultDocument::query()
                ->whereHas('admissionAttempt', function (Builder $aq) use ($cycleId, $institutionId): void {
                    $aq->forPracticeSet(null)
                        ->when($cycleId !== null, fn (Builder $q) => $q->where('academic_cycle_id', $cycleId))
                        ->when($institutionId !== null, fn (Builder $q) => $q->where('institution_id', $institutionId));
                })
                ->count();
        }

        $scoredSessions = ExamSession::query()
            ->forPracticeSet(null)
            ->when($cycleId !== null, fn (Builder $q) => $q->where('academic_cycle_id', $cycleId))
            ->when($institutionId !== null, fn (Builder $q) => $q->whereHas('academicCycle', fn (Builder $cq) => $cq->where('institution_id', $institutionId)))
            ->whereIn('status', ['completed', 'finalized'])
            ->count();

        $scoredCandidatesCount = ScoreRecord::query()
            ->whereIn('admission_attempt_id', clone $scopedAttemptIds)
            ->whereHas('gradingSession', fn (Builder $q) => $q->whereIn('status', ['completed', 'finalized']))
            ->distinct('admission_attempt_id')
            ->count('admission_attempt_id');

        $clearedCount = (clone $scopedAttemptsQuery)
            ->whereHas('latestClearanceReceipt', fn (Builder $q) => $q->where('status', AdmissionClearanceReceipt::STATUS_CONFIRMED))
            ->count();

        $firstChoiceMatchedCount = (clone $scopedAttemptsQuery)
            ->whereHas('latestClearanceReceipt', fn (Builder $q) => $q->where('status', AdmissionClearanceReceipt::STATUS_CONFIRMED))
            ->whereNotNull('preferred_program_code')
            ->whereRaw('preferred_program_code = COALESCE(NULLIF(program_preference_1_code, \'\'), preferred_program_code)')
            ->count();

        $baseDenom = max(1, $totalApps);
        $stageFunnel = [
            ['step' => 1, 'label' => '1. Cycle Setup', 'count' => $programs->count(), 'unit' => 'programs active', 'percent' => 100, 'color' => '#116847'],
            ['step' => 2, 'label' => '2. Applications', 'count' => $totalApps, 'unit' => "{$verifiedApps} verified", 'percent' => $totalApps > 0 ? 100 : 0, 'color' => '#185b94'],
            ['step' => 3, 'label' => '3. Exam Scheduling', 'count' => $scheduledCount, 'unit' => 'examinees assigned', 'percent' => min(100, (int) round(($scheduledCount / $baseDenom) * 100)), 'color' => '#0f766e'],
            ['step' => 4, 'label' => '4. Examination', 'count' => $testedCount, 'unit' => 'candidates tested', 'percent' => min(100, (int) round(($testedCount / $baseDenom) * 100)), 'color' => '#b45309'],
            ['step' => 5, 'label' => '5. Scoring & Prep', 'count' => $scoredSessions, 'unit' => 'sessions scored', 'percent' => $scoredSessions > 0 ? min(100, (int) round(($testedCount / $baseDenom) * 100)) : 0, 'color' => '#9a3412'],
            ['step' => 6, 'label' => '6. Release of Results', 'count' => $releasedCount, 'unit' => 'results released', 'percent' => min(100, (int) round(($releasedCount / $baseDenom) * 100)), 'color' => '#8d1b2e'],
            ['step' => 7, 'label' => '7. Enrollment Clearance', 'count' => $clearedCount, 'unit' => 'clearances confirmed', 'percent' => min(100, (int) round(($clearedCount / $baseDenom) * 100)), 'color' => '#116847'],
        ];

        // Time-Series Granularities (Daily 14d, Weekly 8w, Monthly 6m)
        $now = now();
        $driver = DB::connection()->getDriverName();
        $dayExpr = $driver === 'sqlite' ? "strftime('%Y-%m-%d', created_at)" : "to_char(created_at, 'YYYY-MM-DD')";
        $monthExpr = $driver === 'sqlite' ? "strftime('%Y-%m', created_at)" : "to_char(created_at, 'YYYY-MM')";

        $dailyRows = (clone $scopedAttemptsQuery)
            ->select(DB::raw("{$dayExpr} as ymd"), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', $now->copy()->subDays(13)->startOfDay())
            ->groupBy(DB::raw($dayExpr))
            ->pluck('total', 'ymd')
            ->all();
        $dailyLabels = [];
        $dailyValues = [];
        $peakDailyLabel = null;
        $peakDailyCount = 0;
        for ($i = 13; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i);
            $label = $d->format('M j');
            $val = (int) ($dailyRows[$d->format('Y-m-d')] ?? 0);
            $dailyLabels[] = $label;
            $dailyValues[] = $val;
            if ($val > $peakDailyCount) {
                $peakDailyCount = $val;
                $peakDailyLabel = $label;
            }
        }

        $weeklyLabels = [];
        $weeklyValues = [];
        for ($w = 7; $w >= 0; $w--) {
            $wStart = $now->copy()->subWeeks($w)->startOfWeek();
            $wEnd = $wStart->copy()->endOfWeek();
            $weeklyLabels[] = $wStart->format('M j');
            $weeklyValues[] = (int) (clone $scopedAttemptsQuery)->whereBetween('created_at', [$wStart, $wEnd])->count();
        }

        $monthlyRows = (clone $scopedAttemptsQuery)
            ->select(DB::raw("{$monthExpr} as ym"), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', $now->copy()->subMonths(5)->startOfMonth())
            ->groupBy(DB::raw($monthExpr))
            ->pluck('total', 'ym')
            ->all();
        $monthlyLabels = [];
        $monthlyValues = [];
        for ($m = 5; $m >= 0; $m--) {
            $dt = $now->copy()->subMonths($m);
            $monthlyLabels[] = $dt->format('M Y');
            $monthlyValues[] = (int) ($monthlyRows[$dt->format('Y-m')] ?? 0);
        }

        $dailySum = array_sum($dailyValues);
        $previousCycle = AcademicCycle::query()
            ->when($institutionId !== null, fn (Builder $q) => $q->where('institution_id', $institutionId))
            ->when($cycleId !== null, fn (Builder $q) => $q->where('id', '<', $cycleId))
            ->orderByDesc('id')
            ->first();
        $previousTotal = $previousCycle !== null
            ? AdmissionAttempt::query()
                ->forPracticeSet(null)
                ->where('academic_cycle_id', $previousCycle->id)
                ->when($institutionId !== null, fn (Builder $q) => $q->where('institution_id', $institutionId))
                ->count()
            : 0;
        $yoyDelta = $totalApps - $previousTotal;
        $yoyPercent = $previousTotal > 0 ? round(($yoyDelta / $previousTotal) * 100, 1) : null;

        $cumulative = 0;
        $dailyCumulative = array_map(static function (int $v) use (&$cumulative): int {
            $cumulative += $v;

            return $cumulative;
        }, $dailyValues);

        $prevCount = null;
        foreach ($stageFunnel as &$stageItem) {
            if ($stageItem['step'] === 1 || $stageItem['step'] === 2) {
                $stageItem['step_conversion_percent'] = $stageItem['percent'];
            } else {
                $stageItem['step_conversion_percent'] = ($prevCount !== null && $prevCount > 0)
                    ? min(100, (int) round(($stageItem['count'] / $prevCount) * 100))
                    : 0;
            }
            $prevCount = $stageItem['count'];
        }
        unset($stageItem);

        $assessmentAnalytics = null;
        if ($canViewAssessmentAnalytics && $institutionId !== null) {
            $scoreDist = app(ScoreDistributionDataQuery::class)->forXiamSafe($institutionId, $cycleId);
            $examAtt = app(ExamAttendanceDataQuery::class)->forXiamSafe($institutionId, $cycleId);
            $assessmentAnalytics = [
                'total_examinees_scored' => $scoreDist['total_examinees_scored'] ?? 0,
                'overall_passing_rate_percent' => $scoreDist['overall_passing_rate_percent'] ?? null,
                'subtests' => $scoreDist['subtests'] ?? [],
                'total_sessions' => $examAtt['total_sessions'] ?? 0,
                'total_registered' => $examAtt['total_registered'] ?? 0,
                'total_present' => $examAtt['total_present'] ?? 0,
                'total_absent' => $examAtt['total_absent'] ?? 0,
                'overall_attendance_rate_percent' => $examAtt['overall_attendance_rate_percent'] ?? 0.0,
                'sessions' => array_slice($examAtt['sessions'] ?? [], 0, 10),
            ];
        }

        return [
            'academic_scope' => [
                'can_filter_department' => count($departments) > 1,
                'can_filter_program' => count($programRows) > 1,
                'departments' => $departments,
                'programs' => $programRows,
            ],
            'scope_applied' => [
                'is_global' => $isGlobalScope,
                'department_code' => $selectedDepartmentCode,
                'program_code' => $selectedProgramCode,
                'total_scoped_applications' => $totalApps,
            ],
            'quota_summary' => $quotaSummary,
            'executive_kpis' => [
                'total_applications' => $totalApps,
                'previous_cycle_code' => $previousCycle?->code,
                'previous_cycle_total' => $previousTotal,
                'yoy_delta' => $yoyDelta,
                'yoy_delta_percent' => $yoyPercent,
                'verified_applications' => $verifiedApps,
                'pending_applications' => $pendingApps,
                'needs_correction_applications' => $correctionApps,
                'dismissed_applications' => $dismissedApps,
                'verification_rate_percent' => $totalApps > 0 ? round(($verifiedApps / $totalApps) * 100, 1) : 0.0,
                'scheduled_count' => $scheduledCount,
                'tested_count' => $testedCount,
                'attendance_rate_percent' => $scheduledCount > 0 ? round(($testedCount / $scheduledCount) * 100, 1) : 0.0,
                'scored_sessions_count' => $scoredSessions,
                'scored_candidates_count' => $scoredCandidatesCount,
                'released_count' => $releasedCount,
                'cleared_count' => $clearedCount,
                'clearance_yield_percent' => $totalApps > 0 ? round(($clearedCount / $totalApps) * 100, 1) : 0.0,
                'first_choice_match_count' => $firstChoiceMatchedCount,
                'first_choice_match_percent' => $clearedCount > 0 ? round(($firstChoiceMatchedCount / $clearedCount) * 100, 1) : 0.0,
                'redirected_cleared_count' => max(0, $clearedCount - $firstChoiceMatchedCount),
                'peak_daily_label' => $peakDailyLabel,
                'peak_daily_count' => $peakDailyCount,
                'daily_total_14d' => $dailySum,
                'daily_average_14d' => round($dailySum / 14, 1),
            ],
            'top_pressure_programs' => array_slice($programRows, 0, 5),
            'assessment_analytics' => $assessmentAnalytics,
            'stage_funnel' => $stageFunnel,
            'time_series' => [
                'daily' => ['labels' => $dailyLabels, 'values' => $dailyValues, 'cumulative' => $dailyCumulative],
                'weekly' => ['labels' => $weeklyLabels, 'values' => $weeklyValues],
                'monthly' => ['labels' => $monthlyLabels, 'values' => $monthlyValues],
            ],
        ];
    }
}

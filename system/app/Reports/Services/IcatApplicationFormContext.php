<?php

namespace App\Reports\Services;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Support\ApplicantReference;
use App\Examination\Support\PublishedExamInterval;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Reports\ReportTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Projects only the approved scalar bindings for the official ICAT form. */
final class IcatApplicationFormContext
{
    public const SURFACE_KEY = 'icat_application_form';

    public const PDF_EXPORT_PROFILE = 'lossless-images-v1';

    public const SOURCE_ARTWORK_CHECKSUM = 'e94b8f71349ac582359c317d49f8036d695c1c416dfa88fab3457c97b8d9161d';

    public const COMBINED_TEMPLATE_CHECKSUM = 'a2484b9828fa3e43738568ad5ba7f41ef46e2895add8d43ffb79ba5123b38d3b';

    public const PERMIT_TEMPLATE_CHECKSUM = '742fab952859955db1e7ef51b70ff52afa8579cceb57dd3cc132ef8ee6fd0d25';

    public const NOT_VALID_STATEMENT = 'Not valid as an exam permit — awaiting schedule publication.';

    public const INTERVAL_UNAVAILABLE_STATEMENT = 'Not valid as an exam permit — confirm published times with Guidance.';

    public const EMAIL_DOES_NOT_FIT_MESSAGE = 'The Email address does not fit the official ICAT form. Keep the saved value intact; use paper completion or ask the Registrar for print assistance.';

    public const EMAIL_FIT_SAFE_ERROR = 'icat_email_does_not_fit';

    private const EMAIL_LAYOUTS = [
        'contact_email_top' => ['shape_name' => 'icat_contact_email_top', 'width_pt' => 112.58],
        'contact_email' => ['shape_name' => 'icat_contact_email', 'width_pt' => 184.58],
    ];

    private const SCHOOL_LAYOUTS = [
        'shs_school_name' => ['shape_name' => 'icat_shs_school_name', 'width_pt' => 242.54, 'x_pt' => 165.65, 'y_pt' => 294.92, 'source_height_pt' => 9.0, 'line_spacing' => 180, 'label' => 'Senior high school name'],
        'shs_school_address' => ['shape_name' => 'icat_shs_school_address', 'width_pt' => 199.34, 'x_pt' => 208.85, 'y_pt' => 306.6, 'source_height_pt' => 9.0, 'line_spacing' => 180, 'label' => 'Senior high school address'],
        'prior_school_name' => ['shape_name' => 'icat_prior_school_name', 'width_pt' => 184.94, 'x_pt' => 223.25, 'y_pt' => 328.04, 'source_height_pt' => 9.0, 'line_spacing' => 180, 'label' => 'Previous school name'],
        'prior_school_address' => ['shape_name' => 'icat_prior_school_address', 'width_pt' => 184.94, 'x_pt' => 223.25, 'y_pt' => 339.72, 'source_height_pt' => 9.0, 'line_spacing' => 180, 'label' => 'Previous school address'],
    ];

    private const SCHOOL_FONT_SIZES = [8.0, 7.5, 7.0, 6.5, 6.0];

    private const EMAIL_SPLIT_POINTS = ['@', '.', '_', '+', '-'];

    private const PERMIT_FIELDS = [
        'application_number', 'applicant_name', 'permit_statement', 'exam_campus',
        'exam_room', 'exam_date', 'exam_am', 'exam_pm', 'exam_interval',
    ];

    public static function hasCurrentPublishedAssignment(AdmissionAttempt $attempt): bool
    {
        if ($attempt->getKey() === null) {
            return false;
        }

        $assignment = ExamAssignment::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->whereIn('status', ExamAssignment::ACTIVE_STATUSES)
            ->whereNull('ended_at')
            ->with(['examSession.academicCycle', 'examSession.room'])
            ->orderByDesc('id')
            ->first();
        if (! $attempt->canContinueExistingExamSitting($assignment)) {
            return false;
        }
        $session = $assignment?->examSession;
        $room = $session?->room;
        $interval = $session instanceof ExamSession ? PublishedExamInterval::resolve($session) : null;

        return $assignment !== null
            && $session instanceof ExamSession
            && in_array($session->status, [ExamSession::STATUS_PUBLISHED, ExamSession::STATUS_IN_PROGRESS, ExamSession::STATUS_COMPLETED], true)
            && $session->published_at !== null
            && $interval !== null
            && (int) $session->academic_cycle_id === (int) $attempt->academic_cycle_id
            && (int) $session->academicCycle?->institution_id === (int) $attempt->institution_id
            && $room !== null
            && (int) $room->institution_id === (int) $attempt->institution_id
            && trim((string) ($room->name ?? $room->code ?? '')) !== '';
    }

    public static function isEligibleCurrentTemplate(ReportTemplate $candidate): bool
    {
        $isCombined = self::isApprovedBuiltInTemplate($candidate, 'combined', self::COMBINED_TEMPLATE_CHECKSUM);
        $isPermitCut = self::isApprovedBuiltInTemplate($candidate, 'permit_cut', self::PERMIT_TEMPLATE_CHECKSUM);
        if (! $isCombined && ! $isPermitCut) {
            return false;
        }

        $activeCombined = ReportTemplate::query()
            ->where('surface_key', self::SURFACE_KEY)
            ->where('is_active', true)
            ->where('mode', ReportTemplate::MODE_DOCX)
            ->orderByDesc('id')
            ->first();
        if ($activeCombined === null
            || ! self::isApprovedBuiltInTemplate($activeCombined, 'combined', self::COMBINED_TEMPLATE_CHECKSUM)) {
            return false;
        }
        if ((int) $candidate->getKey() === (int) $activeCombined->getKey()) {
            return $isCombined;
        }

        return $isPermitCut
            && (int) $candidate->institution_id === (int) $activeCombined->institution_id;
    }

    private static function isApprovedBuiltInTemplate(ReportTemplate $template, string $variant, string $checksum): bool
    {
        $builder = is_array($template->builder_json) ? $template->builder_json : [];

        return $template->surface_key === self::SURFACE_KEY
            && $template->mode === ReportTemplate::MODE_DOCX
            && $template->source_kind === ReportTemplate::SOURCE_DOCX
            && $template->institution_id === null
            && $template->created_by_user_id === null
            && is_string($template->document_checksum)
            && hash_equals($checksum, $template->document_checksum)
            && ($builder['icat_variant'] ?? null) === $variant
            && ($builder['icat_artwork_source_checksum'] ?? null) === self::SOURCE_ARTWORK_CHECKSUM;
    }

    /** @return array{fields:array<string,string>,fingerprint:string,email_typography?:array<string,mixed>} */
    public function forAttempt(AdmissionAttempt $attempt, ReportTemplate $template): array
    {
        $identity = $attempt->identity;
        $reference = (string) $attempt->reference_code;
        $digits = ApplicantReference::paddedDigits($reference, $attempt->academicCycle, 4);
        $officialNumber = $digits === null
            ? ''
            : 'ICAT-TC'.ApplicantReference::cycleYearFourDigits($attempt->academicCycle).'-'.$digits;
        $applicationDate = CarbonImmutable::instance($attempt->created_at)->setTimezone('Asia/Manila');
        $birthdate = $identity?->birthdate;
        $age = $birthdate === null ? '' : (string) (int) $birthdate->diffInYears($applicationDate);
        $assignment = $attempt->examAssignments
            ->filter(static fn (ExamAssignment $assignment): bool => $assignment->isActive())
            ->sortByDesc('id')
            ->first();
        $session = $assignment?->examSession;
        $publishedAssignment = $attempt->canContinueExistingExamSitting($assignment)
            && $assignment !== null
            && $session instanceof ExamSession
            && in_array($session->status, [ExamSession::STATUS_PUBLISHED, ExamSession::STATUS_IN_PROGRESS, ExamSession::STATUS_COMPLETED], true)
            && $session->published_at !== null;
        $interval = $publishedAssignment
            && (int) $session->academic_cycle_id === (int) $attempt->academic_cycle_id
            && (int) $session->academicCycle?->institution_id === (int) $attempt->institution_id
            && (int) $session->room?->institution_id === (int) $attempt->institution_id
            && $assignment->ended_at === null
                ? PublishedExamInterval::resolve($session)
                : null;
        $start = $interval === null ? null : $interval['starts_at']->setTimezone('Asia/Manila');
        $end = $interval === null ? null : $interval['ends_at']->setTimezone('Asia/Manila');
        $room = $publishedAssignment ? trim((string) ($session?->room?->name ?? $session?->room?->code ?? '')) : '';
        $schedulePublished = $interval !== null && $room !== '';
        $sameInterval = $schedulePublished
            && $start->toDateString() === $end->toDateString()
            && $start->format('s') === '00'
            && $end->format('s') === '00'
            && (($start->format('H:i') === '08:00' && $end->format('H:i') === '11:00')
                || ($start->format('H:i') === '13:00' && $end->format('H:i') === '16:00'));
        $permitStatement = $schedulePublished
            ? 'Your application to take the ISPSC COLLEGE ADMISSION TEST has been APPROVED.'
            : ($publishedAssignment ? self::INTERVAL_UNAVAILABLE_STATEMENT : self::NOT_VALID_STATEMENT);
        $campuses = [
            'sta maria' => 'campus_sta_maria',
            'sta. maria' => 'campus_sta_maria',
            'sta. maria campus' => 'campus_sta_maria',
            'narvacan' => 'campus_narvacan',
            'santiago' => 'campus_santiago',
            'main' => 'campus_main',
            'main campus' => 'campus_main',
            'tagudin' => 'campus_tagudin',
            'cervantes' => 'campus_cervantes',
            'candon' => 'campus_candon',
        ];
        $campusFields = array_fill_keys([
            'campus_sta_maria', 'campus_narvacan', 'campus_santiago', 'campus_main',
            'campus_tagudin', 'campus_cervantes', 'campus_candon',
        ], '');
        $campusFields['campus_tagudin'] = '1';
        $alternateCampusKey = $campuses[strtolower(trim((string) $attempt->campus_preference_2))] ?? null;
        if ($alternateCampusKey !== null && $alternateCampusKey !== 'campus_tagudin') {
            $campusFields[$alternateCampusKey] = '2';
        }
        $lastName = trim(implode(' ', array_filter([
            $identity?->last_name,
            $identity?->suffix,
        ], static fn ($part): bool => is_string($part) && trim($part) !== '')));
        $programOne = (string) ($attempt->program_preference_1_code ?? '');
        $programTwo = (string) ($attempt->program_preference_2_code ?? '');
        $culturalStatus = $attempt->indigenous_peoples_status instanceof ApplicantStatusDeclarationResponse
            ? $attempt->indigenous_peoples_status->value
            : $attempt->indigenous_peoples_status;
        $fields = [
            'last_name' => $lastName,
            'first_name' => (string) ($identity?->first_name ?? ''),
            'middle_name' => (string) ($identity?->middle_name ?? ''),
            'age' => $age,
            'sex_male' => $identity?->sex === 'male' ? 'X' : '',
            'sex_female' => $identity?->sex === 'female' ? 'X' : '',
            'birth_month' => $birthdate?->format('m') ?? '',
            'birth_day' => $birthdate?->format('d') ?? '',
            'birth_year' => $birthdate?->format('Y') ?? '',
            'lrn' => (string) ($attempt->lrn ?? ''),
            'place_of_birth' => (string) ($attempt->place_of_birth ?? ''),
            'permanent_address' => implode(', ', array_filter([$attempt->address_line, $attempt->city, $attempt->province, $attempt->zip_code], static fn ($part): bool => is_string($part) && trim($part) !== '')),
            'citizenship' => (string) ($attempt->citizenship ?? ''),
            'religion' => (string) ($attempt->religion ?? ''),
            'contact_phone' => (string) ($attempt->contact_phone ?? ''),
            'contact_email_top' => (string) ($attempt->contact_email ?? ''),
            'contact_email' => (string) ($attempt->contact_email ?? ''),
            'cultural_minority_yes' => $culturalStatus === 'yes' ? 'X' : '',
            'cultural_minority_no' => $culturalStatus === 'no' ? 'X' : '',
            'cultural_minority_specify' => $culturalStatus === 'yes' ? (string) ($attempt->cultural_minority_group ?? '') : '',
            'shs_school_name' => $attempt->applicant_type === 'new' ? (string) ($attempt->last_school_enrolled ?? '') : '',
            'shs_school_address' => $attempt->applicant_type === 'new' ? (string) ($attempt->shs_school_address ?? '') : '',
            'shs_completion_month_year' => $attempt->applicant_type === 'new' && in_array($attempt->shs_completion_status, ['currently_enrolled', 'graduated'], true) ? $this->monthYear($attempt->shs_completion_month ?? null, $attempt->shs_completion_year ?? null) : '',
            'prior_school_name' => $attempt->applicant_type === 'transferee' ? (string) ($attempt->last_school_enrolled ?? '') : '',
            'prior_school_address' => $attempt->applicant_type === 'transferee' ? (string) ($attempt->prior_school_address ?? '') : '',
            'prior_attended_month_year' => $attempt->applicant_type === 'transferee' ? $this->monthYear($attempt->prior_attended_month ?? null, $attempt->prior_attended_year ?? null) : '',
            ...$campusFields,
            'first_choice' => $programOne,
            'second_choice' => $programTwo,
            'application_number' => $officialNumber,
            'applicant_name' => $identity?->fullName() ?? '',
            'permit_statement' => $permitStatement,
            'exam_campus' => $schedulePublished ? 'Tagudin Campus' : '',
            'exam_room' => $schedulePublished ? $room : '',
            'exam_date' => $schedulePublished ? $start->format('F j, Y') : '',
            'exam_am' => $sameInterval && $start?->format('H:i') === '08:00' ? 'X' : '',
            'exam_pm' => $sameInterval && $start?->format('H:i') === '13:00' ? 'X' : '',
            'exam_interval' => $schedulePublished
                ? $start->format('g:i A').' – '.$end->format('g:i A').' · Call time: '.$start->subHour()->format('g:i A')
                : '',
        ];

        $isPermit = $template->document_checksum === self::PERMIT_TEMPLATE_CHECKSUM;
        $offending = [];
        $emailTypography = $isPermit ? null : $this->fitEmailTypography($fields, $offending);
        $this->assertFitsOfficialLayout($fields, $isPermit, $offending);
        $photoBinding = (new IcatPhotoBindingForAttempt)->resolve($attempt);

        $fingerprintData = [
            'attempt_id' => (int) $attempt->getKey(),
            'attempt_version' => (int) $attempt->version,
            'status' => $attempt->status,
            'template_checksum' => $template->sourceChecksum(),
            'assignment_id' => $assignment?->getKey(),
            'assignment_status' => $assignment?->status,
            'session_id' => $session?->getKey(),
            'session_status' => $session?->status,
            'published_at' => $session?->published_at?->toIso8601String(),
            'session_version' => $session?->version,
            'published_interval_identity' => $interval['identity'] ?? null,
            'photo_binding' => $photoBinding,
            'pdf_export_profile' => self::PDF_EXPORT_PROFILE,
            'fields' => $fields,
        ];
        if ($emailTypography !== null) {
            $fingerprintData['email_typography'] = $emailTypography;
        }
        $contextHash = hash('sha256', json_encode($fingerprintData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return [
            'fields' => $fields,
            'fingerprint' => $contextHash,
            ...($emailTypography === null ? [] : ['email_typography' => $emailTypography]),
            'photo_binding' => $photoBinding,
        ];
    }

    private function monthYear(mixed $month, mixed $year): string
    {
        if ($month === null || $year === null || $month === '' || $year === '') {
            return '';
        }

        return sprintf('%02d/%04d', (int) $month, (int) $year);
    }

    /**
     * @param  array<string,string>  $fields
     * @param  array<string,true>  $offending
     */
    private function assertFitsOfficialLayout(array $fields, bool $permitOnly, array &$offending): void
    {
        $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        if (! function_exists('imagettfbbox') || ! is_file($font)) {
            throw new \RuntimeException('ICAT form text-fit measurement is unavailable; printing is held to prevent clipped official fields.');
        }
        $bounds = [
            'last_name' => [141.74, 9, 8], 'first_name' => [141.74, 9, 8], 'middle_name' => [128.54, 9, 8],
            'age' => [11.28, 9, 8], 'sex_male' => [13.68, 9, 8], 'sex_female' => [13.68, 9, 8],
            'birth_month' => [55.32, 9, 8], 'birth_day' => [26.54, 9, 8], 'birth_year' => [40.92, 9, 8],
            'lrn' => [112.58, 9, 8], 'place_of_birth' => [314.21, 9, 8], 'permanent_address' => [343.01, 9, 8],
            'citizenship' => [55.32, 9, 8], 'religion' => [84.12, 9, 8], 'contact_phone' => [84.12, 9, 8],
            'contact_email_top' => [112.58, 8.5, 7.5], 'contact_email' => [184.58, 8.5, 7.5],
            'cultural_minority_yes' => [13.68, 9, 8], 'cultural_minority_no' => [13.68, 9, 8], 'cultural_minority_specify' => [98.65, 9, 8],
            'prior_attended_month_year' => [83.76, 9, 8],
            'campus_sta_maria' => [13.68, 9, 8], 'campus_narvacan' => [13.68, 9, 8], 'campus_santiago' => [13.68, 9, 8],
            'campus_main' => [13.68, 9, 8], 'campus_tagudin' => [13.68, 9, 8], 'campus_cervantes' => [13.68, 9, 8],
            'campus_candon' => [13.68, 9, 8], 'first_choice' => [55.34, 17, 7.5], 'second_choice' => [40.92, 17, 7.5],
            'application_number' => [111.5, 9, 8], 'applicant_name' => [170.54, 22.08, 8],
            'permit_statement' => [252, 17, 7.5], 'exam_campus' => [98.54, 9, 8],
            'exam_room' => [84.14, 9, 8], 'exam_date' => [112.58, 9, 8], 'exam_am' => [14.04, 9, 8],
            'exam_pm' => [14.04, 9, 8], 'exam_interval' => [184.58, 8.5, 7.5],
        ];
        $labels = [
            'last_name' => 'Last name', 'first_name' => 'First name', 'middle_name' => 'Middle name',
            'age' => 'Age', 'sex_male' => 'Sex (male)', 'sex_female' => 'Sex (female)',
            'birth_month' => 'Birth month', 'birth_day' => 'Birth day', 'birth_year' => 'Birth year',
            'lrn' => 'Learner Reference Number', 'place_of_birth' => 'Place of birth', 'permanent_address' => 'Permanent address',
            'citizenship' => 'Citizenship', 'religion' => 'Religion', 'contact_phone' => 'Contact number',
            'cultural_minority_yes' => 'Cultural minority (Yes)', 'cultural_minority_no' => 'Cultural minority (No)',
            'cultural_minority_specify' => 'Cultural minority details',
            'shs_school_name' => 'Senior high school name', 'shs_school_address' => 'Senior high school address',
            'prior_school_name' => 'Previous school name', 'prior_school_address' => 'Previous school address',
            'prior_attended_month_year' => 'Previous school attendance dates',
            'campus_sta_maria' => 'Campus (Sta. Maria)', 'campus_narvacan' => 'Campus (Narvacan)', 'campus_santiago' => 'Campus (Santiago)',
            'campus_main' => 'Campus (Main)', 'campus_tagudin' => 'Campus (Tagudin)', 'campus_cervantes' => 'Campus (Cervantes)',
            'campus_candon' => 'Campus (Candon)', 'first_choice' => 'First program choice', 'second_choice' => 'Second program choice',
            'application_number' => 'Application number', 'applicant_name' => 'Applicant name',
            'permit_statement' => 'Permit statement', 'exam_campus' => 'Examination campus',
            'exam_room' => 'Examination room', 'exam_date' => 'Examination date', 'exam_am' => 'Morning schedule',
            'exam_pm' => 'Afternoon schedule', 'exam_interval' => 'Examination interval',
        ];
        foreach ($bounds as $field => [$width, $height, $fontSize]) {
            if ($field === 'contact_email_top' || $field === 'contact_email'
                || ($permitOnly && ! in_array($field, self::PERMIT_FIELDS, true))) {
                continue;
            }
            $value = trim($fields[$field] ?? '');
            if ($value === '') {
                continue;
            }
            $maxLines = max(1, (int) floor($height / ($fontSize + 1)));
            $currentLine = '';
            $lineCount = 1;
            $doesNotFit = false;
            foreach (preg_split('/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                if ($this->textWidthPoints($word, $fontSize, $font) > $width) {
                    $doesNotFit = true;
                    break;
                }
                $candidate = $currentLine === '' ? $word : $currentLine.' '.$word;
                if ($this->textWidthPoints($candidate, $fontSize, $font) <= $width) {
                    $currentLine = $candidate;

                    continue;
                }
                $lineCount++;
                if ($lineCount > $maxLines) {
                    $doesNotFit = true;
                    break;
                }
                $currentLine = $word;
            }
            if ($doesNotFit) {
                $offending[$labels[$field] ?? $field] = true;
            }
        }
        if ($offending !== []) {
            $messages = [];
            if (isset($offending['Email address'])) {
                $messages[] = self::EMAIL_DOES_NOT_FIT_MESSAGE;
                unset($offending['Email address']);
            }
            if ($offending !== []) {
                $schoolLabels = ['Senior high school name', 'Senior high school address', 'Previous school name', 'Previous school address'];
                $schoolGuidance = array_intersect_key($offending, array_fill_keys($schoolLabels, true)) !== []
                    ? ' School values must fit their official spans even at 6 pt.'
                    : '';
                $messages[] = 'These saved values do not fit the official ICAT form: '.implode(', ', array_keys($offending)).'. The saved values are unchanged and will not be shortened or omitted.'.$schoolGuidance.' Complete the form on paper, or ask the Registrar for print assistance.';
            }
            throw ValidationException::withMessages(['document' => $messages]);
        }
    }

    /**
     * @param  array<string,string>  $fields
     * @param  array<string,true>  $offending
     * @return array{
     *     contact_email_top:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     contact_email:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     shs_school_name:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     shs_school_address:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     prior_school_name:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     prior_school_address:array{font_pt:float,width_pt:float,line_count:int,height_pt:float,break_after_bytes:?int,shape_name:string},
     *     identity:string
     * }
     */
    private function fitEmailTypography(array $fields, array &$offending): array
    {
        $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        $fontChecksum = hash_file('sha256', $font);
        if (! function_exists('imagettfbbox') || ! is_string($fontChecksum)) {
            throw new \RuntimeException('ICAT form text-fit measurement is unavailable; printing is held to prevent clipped official fields.');
        }
        $plans = [];
        foreach (self::EMAIL_LAYOUTS as $field => $layout) {
            $email = $fields[$field] ?? '';
            $emailIsMeasurable = $email === '' || (preg_match('//u', $email) === 1 && preg_match('/\\A[\\x20-\\x7E]*\\z/D', $email) === 1);
            if (! $emailIsMeasurable) {
                $offending['Email address'] = true;
            }
            $plan = null;
            foreach ([7.5, 7.0] as $fontSize) {
                if ($emailIsMeasurable && ($email === '' || $this->textWidthPoints($email, $fontSize, $font) <= $layout['width_pt'])) {
                    $plan = [
                        'font_pt' => $fontSize,
                        'width_pt' => $layout['width_pt'],
                        'line_count' => 1,
                        'height_pt' => 8.5,
                        'break_after_bytes' => null,
                        'shape_name' => $layout['shape_name'],
                    ];
                    break;
                }
            }
            if ($plan === null && $field === 'contact_email_top' && $emailIsMeasurable) {
                $break = $this->measuredEmailSplit($email, $layout['width_pt'], $font);
                if ($break !== null) {
                    $plan = [
                        'font_pt' => 7.0,
                        'width_pt' => $layout['width_pt'],
                        'line_count' => 2,
                        'height_pt' => 18.0,
                        'break_after_bytes' => $break,
                        'shape_name' => $layout['shape_name'],
                    ];
                }
            }
            if ($plan === null) {
                $offending['Email address'] = true;
                $plan = [
                    'font_pt' => 7.0,
                    'width_pt' => $layout['width_pt'],
                    'line_count' => 1,
                    'height_pt' => 8.5,
                    'break_after_bytes' => null,
                    'shape_name' => $layout['shape_name'],
                ];
            }
            $plans[$field] = $plan;
        }

        $schoolPlans = [];
        foreach (self::SCHOOL_LAYOUTS as $field => $layout) {
            $value = $fields[$field] ?? '';
            $valueIsMeasurable = $value === '' || preg_match('//u', $value) === 1;
            if (! $valueIsMeasurable) {
                $offending[$layout['label']] = true;
            }
            $plan = null;
            foreach (self::SCHOOL_FONT_SIZES as $fontSize) {
                if ($valueIsMeasurable && ($value === '' || $this->textWidthPoints($value, $fontSize, $font) <= $layout['width_pt'])) {
                    $plan = [
                        'font_pt' => $fontSize,
                        'width_pt' => $layout['width_pt'],
                        'line_count' => 1,
                        'height_pt' => 9.0,
                        'break_after_bytes' => null,
                        'shape_name' => $layout['shape_name'],
                    ];
                    break;
                }
            }
            if ($plan === null) {
                $offending[$layout['label']] = true;
                $plan = [
                    'font_pt' => 6.0,
                    'width_pt' => $layout['width_pt'],
                    'line_count' => 1,
                    'height_pt' => 9.0,
                    'break_after_bytes' => null,
                    'shape_name' => $layout['shape_name'],
                ];
            }
            $schoolPlans[$field] = $plan;
        }

        $identity = hash('sha256', json_encode([
            'algorithm' => 'icat-email-and-school-text-fit-v2',
            'measurement_font_sha256' => $fontChecksum,
            'measurement_font_path' => $font,
            'email_sizes_pt' => [7.5, 7.0],
            'school_sizes_pt' => self::SCHOOL_FONT_SIZES,
            'email_layouts' => [
                'contact_email_top' => ['shape_name' => 'icat_contact_email_top', 'x_pt' => 396.07, 'y_pt' => 188.05, 'width_pt' => 112.58, 'source_height_pt' => 8.5, 'maximum_height_pt' => 18.0],
                'contact_email' => ['shape_name' => 'icat_contact_email', 'x_pt' => 324.07, 'y_pt' => 262.84, 'width_pt' => 184.58, 'source_height_pt' => 8.5],
            ],
            'school_layouts' => self::SCHOOL_LAYOUTS,
            'email_breaks' => self::EMAIL_SPLIT_POINTS,
            'email_plans' => $plans,
            'school_plans' => $schoolPlans,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return [...$plans, ...$schoolPlans, 'identity' => $identity];
    }

    private function measuredEmailSplit(string $value, float $width, string $font): ?int
    {
        preg_match_all('/\\X/u', $value, $graphemes);
        $prefix = '';
        $bestNatural = null;
        $bestAny = null;
        foreach ($graphemes[0] as $index => $grapheme) {
            $prefix .= $grapheme;
            if ($index === count($graphemes[0]) - 1) {
                break;
            }
            $suffix = substr($value, strlen($prefix));
            if ($this->textWidthPoints($prefix, 7.0, $font) > $width || $this->textWidthPoints($suffix, 7.0, $font) > $width) {
                continue;
            }
            $candidate = ['offset' => strlen($prefix), 'imbalance' => abs($this->textWidthPoints($prefix, 7.0, $font) - $this->textWidthPoints($suffix, 7.0, $font))];
            if ($bestAny === null || $candidate['imbalance'] < $bestAny['imbalance']) {
                $bestAny = $candidate;
            }
            if (in_array($grapheme, self::EMAIL_SPLIT_POINTS, true)
                && ($bestNatural === null || $candidate['imbalance'] < $bestNatural['imbalance'])) {
                $bestNatural = $candidate;
            }
        }

        return ($bestNatural ?? $bestAny)['offset'] ?? null;
    }

    private function textWidthPoints(string $text, float $fontSize, string $font): float
    {
        $box = imagettfbbox($fontSize, 0, $font, $text);
        if (! is_array($box)) {
            throw new \RuntimeException('ICAT form text-fit measurement failed.');
        }

        return abs((float) $box[2] - (float) $box[0]) * (72 / 96);
    }
}

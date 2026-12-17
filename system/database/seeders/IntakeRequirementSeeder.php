<?php

namespace Database\Seeders;

use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use Illuminate\Database\Seeder;

class IntakeRequirementSeeder extends Seeder
{
    public function run(): void
    {
        $institution = Institution::query()->where('code', 'SYN-INST-001')->first()
            ?? Institution::query()->first()
            ?? Institution::query()->create([
                'name' => (string) config('public-site.institution.name', 'Ilocos Sur Polytechnic State College'),
                'code' => 'SYN-INST-001',
            ]);
        $isDedicatedDocumentDemo = (string) config('database.connections.'.config('database.default').'.database') === 'document_submission_demo';

        $requirements = [
            [
                'code' => 'psa_secpa',
                'label' => 'PSA Birth Certificate (SECPA Original + 2 Photocopies)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 10,
                'details_plain_text' => "Submit original copy on Security Paper (SECPA) issued by the Philippine Statistics Authority (PSA) plus two (2) clean photocopies.\n- Child and parents' names, birthdate, and registry number must be completely legible.\n- If SECPA is blurred or damaged, attach a certified true copy from the Local Civil Registrar (LCR).",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'good_moral',
                'label' => 'Certificate of Good Moral Character (Original)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 20,
                'details_plain_text' => "Original Certificate of Good Moral Character issued by the School Principal, Guidance Counselor, or Dean of the last school attended.\n- Must be dated within the last 6 months.\n- Must bear the school's official dry seal.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'passport_photos',
                'label' => 'Passport-size Photos with Nametag (2 physical copies)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 30,
                'details_plain_text' => "Two (2) identical passport-size colored photographs taken within the last 6 months.\n- Plain white background, neutral face expression, formal attire (with collar).\n- Each physical photo must carry a nametag: SURNAME, FIRST NAME, MIDDLE NAME.\n- Online upload accepts one optional digital file only. It does not replace or waive the two physical photos or their nametags.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'valid_id_copy',
                'label' => 'Photocopy of Valid ID (Front and Back)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => false,
                'is_active' => false,
                'sort_order' => 40,
                'details_plain_text' => "One (1) clear photocopy of a valid identification card (e.g., Senior High School ID, National ID/ePhilID, Driver's License, or Passport).\n- Both front and back sides must be copied on a single page showing photo and signature.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'brown_envelope',
                'label' => 'One (1) Long Brown Envelope (10x15")',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_CONTAINER,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 50,
                'details_plain_text' => "Standard 10x15 inch brown documentary mailing envelope.\n- Print applicant name, intended course, and contact number in bold capital letters at the upper left corner.\n- Physical item required at counter verification; no online upload.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'form_138',
                'label' => 'Senior High School Report Card (Form 138 / SF-9 - Original)',
                'applicant_track' => IntakeRequirement::TRACK_FRESHMAN,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 60,
                'details_plain_text' => "DepEd Form 138 / SF-9 with complete Grade 11 and Grade 12 quarterly ratings, Learner Reference Number (LRN), and Principal's signature.\n- Graduating students may submit a Certificate of Candidacy for Graduation pending final card release.\n- Physical original must be surrendered during Registrar clearance.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'white_folder',
                'label' => 'One (1) Long White Folder',
                'applicant_track' => IntakeRequirement::TRACK_FRESHMAN,
                'item_kind' => IntakeRequirement::KIND_CONTAINER,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 70,
                'details_plain_text' => 'Standard long white tagboard folder for filing applicant permanent student dossier at the Registrar.',
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'tor',
                'label' => 'Official Transcript of Records (TOR) / Certificate of Grades',
                'applicant_track' => IntakeRequirement::TRACK_TRANSFEREE,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 80,
                'details_plain_text' => "Official Transcript of Records (TOR) or certified Certificate of Final Grades from the college or university last attended.\n- Must reflect all courses taken, units earned, and semester marks.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'honorable_dismissal',
                'label' => 'Transfer Credential / Certificate of Honorable Dismissal',
                'applicant_track' => IntakeRequirement::TRACK_TRANSFEREE,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 90,
                'details_plain_text' => 'Official Transfer Certificate / Honorable Dismissal certifying that the student has been cleared of academic and financial obligations from previous school.',
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'als_cor',
                'label' => 'ALS Certificate of Rating (COR - Original)',
                'applicant_track' => IntakeRequirement::TRACK_ALS,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 100,
                'details_plain_text' => 'DepEd Alternative Learning System (ALS) Accreditation & Equivalency (A&E) Certificate of Rating showing a passing score for secondary level.',
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'als_eligibility',
                'label' => 'ALS Certificate of College Eligibility (Original)',
                'applicant_track' => IntakeRequirement::TRACK_ALS,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 110,
                'details_plain_text' => 'Official DepEd certification confirming the ALS passer is qualified and eligible for admission into tertiary degree programs.',
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [],
            ],
            [
                'code' => 'ncip_cert',
                'label' => 'NCIP Certificate of Confirmation (Photocopy)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 120,
                'details_plain_text' => "Photocopy of Certificate of Confirmation issued by the National Commission on Indigenous Peoples (NCIP) or recognized tribal leader.\n- Optional submission used to verify eligibility for student welfare, cultural programs, and institutional assistance.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [
                    ['field_key' => 'indigenous_peoples_status', 'equals_value' => 'yes'],
                ],
            ],
            [
                'code' => 'pwd_id',
                'label' => 'PWD Identification Card (Photocopy, Front & Back)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 130,
                'details_plain_text' => "Photocopy of valid PWD ID issued by the City/Municipal PDAO or MSWDO, or medical certificate from an accredited physician.\n- Used to prepare accessibility arrangements and statutory privileges.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [
                    ['field_key' => 'pwd_status', 'equals_value' => 'yes'],
                ],
            ],
            [
                'code' => 'solo_parent_id',
                'label' => 'Solo Parent ID (Photocopy, Front & Back)',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 140,
                'details_plain_text' => "Photocopy of valid Solo Parent ID issued by the City/Municipal Social Welfare and Development Office (CSWDO/MSWDO) pursuant to RA 11861.\n- Used for student support coordination.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [
                    ['field_key' => 'solo_parent_status', 'equals_value' => 'yes'],
                ],
            ],
            [
                'code' => 'four_ps_card',
                'label' => '4Ps Pantawid ID / DSWD Certificate of Registration',
                'applicant_track' => IntakeRequirement::TRACK_ALL,
                'item_kind' => IntakeRequirement::KIND_DOCUMENT,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 150,
                'details_plain_text' => "Photocopy of Pantawid Pamilyang Pilipino Program (4Ps) beneficiary card or certified DSWD registration certificate.\n- Used for UniFAST/TES and student financial assistance verification.",
                'online_submission_enabled' => false,
                'show_optional_upload_on_apply' => false,
                'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
                'conditions' => [
                    ['field_key' => 'four_ps_status', 'equals_value' => 'yes'],
                ],
            ],
        ];

        foreach ($requirements as $reqData) {
            $conditions = $reqData['conditions'] ?? [];
            $policyData = [
                'online_submission_enabled' => $reqData['online_submission_enabled'],
                'show_optional_upload_on_apply' => $reqData['show_optional_upload_on_apply'],
                'condition_mode' => $reqData['condition_mode'],
            ];
            if ($reqData['code'] === 'passport_photos' && $isDedicatedDocumentDemo) {
                $policyData['online_submission_enabled'] = true;
                $policyData['show_optional_upload_on_apply'] = true;
            }

            $rootData = array_diff_key($reqData, [
                'conditions' => true,
                'online_submission_enabled' => true,
                'show_optional_upload_on_apply' => true,
                'condition_mode' => true,
            ]);

            /** @var IntakeRequirement $requirement */
            $requirement = IntakeRequirement::query()->firstOrNew([
                'institution_id' => $institution->id,
                'code' => $rootData['code'],
            ]);

            $isNew = ! $requirement->exists;
            if ($isNew) {
                $requirement->fill($rootData);
                $requirement->version = 1;
                $requirement->save();
            } else {
                // Preserve staff-edited labels or values if they exist; update details if previously null
                if ($requirement->details_plain_text === null && isset($rootData['details_plain_text'])) {
                    $requirement->details_plain_text = $rootData['details_plain_text'];
                    $requirement->save();
                }
            }

            // Ensure requirement has an immutable policy snapshot
            if ($requirement->current_policy_id === null || $isNew) {
                $policy = $requirement->policies()->create([
                    'revision' => 1,
                    'predecessor_policy_id' => null,
                    'root_version' => $requirement->version,
                    'label' => $requirement->label,
                    'details_plain_text' => $requirement->details_plain_text,
                    'applicant_track' => $requirement->applicant_track,
                    'item_kind' => $requirement->item_kind,
                    'is_mandatory' => (bool) $requirement->is_mandatory,
                    'is_active' => (bool) $requirement->is_active,
                    'sort_order' => (int) $requirement->sort_order,
                    'online_submission_enabled' => $policyData['online_submission_enabled'],
                    'show_optional_upload_on_apply' => $policyData['show_optional_upload_on_apply'],
                    'condition_mode' => $policyData['condition_mode'],
                    'created_at' => now(),
                ]);

                foreach ($conditions as $cond) {
                    $policy->conditions()->create([
                        'field_key' => $cond['field_key'],
                        'equals_value' => $cond['equals_value'],
                    ]);
                }

                $requirement->current_policy_id = $policy->id;
                $requirement->save();
            }
        }
    }
}

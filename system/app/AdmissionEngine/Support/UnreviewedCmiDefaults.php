<?php

namespace App\AdmissionEngine\Support;

use App\Foundation\Support\EducationCatalogSourcePackage;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use InvalidArgumentException;
use RuntimeException;

final class UnreviewedCmiDefaults
{
    private const METRICS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    private const CATEGORY_ORDER = ['not', 'less', 'good', 'highly'];

    /** @var array<string,mixed>|null */
    private ?array $educationAlignmentReviewsCache = null;

    /** @var array<string,mixed>|null */
    private ?array $educationSourcePackageCache = null;

    private bool $educationMappingValidated = false;

    public function __construct(private readonly EducationCatalogSourcePackage $educationCatalogSourcePackage) {}

    /** @var array<string, list<array{url:string,title:string}>> */
    private const PROGRAM_SOURCES = [
        'BSEd' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-75-s.-2017.pdf', 'title' => 'CHED CMO 75, s. 2017 — Policies, Standards and Guidelines for the Bachelor of Secondary Education'],
            ['url' => 'https://drive.google.com/file/d/1E0gI6ao4ZjNZ3ExRKVMsWjxUDPfJS07c/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Secondary Education curriculum'],
        ],
        'BSEd-Eng' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-75-s.-2017.pdf', 'title' => 'CHED CMO 75, s. 2017 — BSEd English specialization outcomes and sample curriculum'],
            ['url' => 'https://drive.google.com/file/d/1E0gI6ao4ZjNZ3ExRKVMsWjxUDPfJS07c/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Secondary Education curriculum'],
        ],
        'BSEd-Math' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-75-s.-2017.pdf', 'title' => 'CHED CMO 75, s. 2017 — BSEd Mathematics specialization outcomes and sample curriculum'],
            ['url' => 'https://drive.google.com/file/d/1E0gI6ao4ZjNZ3ExRKVMsWjxUDPfJS07c/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Secondary Education curriculum'],
        ],
        'BEEd' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-74-s.-2017.pdf', 'title' => 'CHED CMO 74, s. 2017 — Bachelor of Elementary Education'],
            ['url' => 'https://drive.google.com/file/d/1zPj_-E53mVCTBhWZQBGK2EwAFfB291TH/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Elementary Education curriculum'],
        ],
        'BPEd' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-80-s.-2017.pdf', 'title' => 'CHED CMO 80, s. 2017 — Bachelor of Physical Education'],
            ['url' => 'https://drive.google.com/file/d/1W9uYylaIYxT8-DuRvosoYu6iNFmp28oL/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Physical Education curriculum'],
        ],
        'BSBA' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-17-s-2017.pdf', 'title' => 'CHED CMO 17, s. 2017 — Bachelor of Science in Business Administration'],
            ['url' => 'https://drive.google.com/file/d/1CA0h358Gty4gvQJsZ1EPTl1plj7syjLv/view?usp=sharing', 'title' => 'ISPSC Tagudin BSBA Financial Management curriculum'],
        ],
        'BSEntrep' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-18-s-2017.pdf', 'title' => 'CHED CMO 18, s. 2017 — Bachelor of Science in Entrepreneurship'],
            ['url' => 'https://drive.google.com/file/d/1-78-1e2cIHKRvOWUMEronAM8mzWEuBqa/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Science in Entrepreneurship curriculum; source package flags internal inconsistency'],
        ],
        'BPA' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-No.06-s2010.pdf', 'title' => 'CHED CMO 6, s. 2010 — Bachelor in Public Administration'],
            ['url' => 'https://drive.google.com/file/d/173h05Zdo3AFBXEH7T3G0LXiKNvIsFMoU/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Science in Public Administration curriculum'],
        ],
        'BSIT' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-no.-25-s.-2015.pdf', 'title' => 'CHED CMO 25, s. 2015 — Bachelor of Science in Information Technology'],
            ['url' => 'https://drive.google.com/file/d/1K8YDi3KZ6kpk8oSVqnMM9T-_qHW1UiH6/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Science in Information Technology curriculum'],
        ],
        'BSMath' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-48-s-2017.pdf', 'title' => 'CHED CMO 48, s. 2017 — Bachelor of Science in Mathematics'],
            ['url' => 'https://drive.google.com/file/d/1EzC-ugduHl1TtOhLPAt5kGLvQSoX0jlr/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Science in Mathematics curriculum'],
        ],
        'BA-EL' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-24-s-2017.pdf', 'title' => 'CHED CMO 24, s. 2017 — Bachelor of Arts in English Language Studies'],
            ['url' => 'https://drive.google.com/file/d/17ZzIvMlrdNMVIzDcRh2ECQg5rQznq7mQ/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Arts in English Language curriculum'],
        ],
        'BA-Psych' => [
            ['url' => 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-34-s-2017.pdf', 'title' => 'CHED CMO 34, s. 2017 — Undergraduate Psychology'],
            ['url' => 'https://drive.google.com/file/d/1qmvha3GbHRbLF849W2SHIObkbC94G-4W/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Arts in Psychology curriculum'],
        ],
        'BASS' => [
            ['url' => 'https://drive.google.com/file/d/1CSY2tm8nBZWLq9Kl0ZkuETf7MbJ2qSoY/view?usp=sharing', 'title' => 'ISPSC Tagudin Bachelor of Arts in Social Science curriculum'],
        ],
    ];

    /**
     * The cut points and weights below are editable authoring judgments. They are
     * not curriculum facts, psychometric norms, admission rules, or validated fit.
     *
     * @var array<string, array{cutpoints: array<string, list<int>>, weights: list<int>, relationships: list<array{pathway:string,namespace:string,key:string,category:string,rationale:string,sources:list<string>}>}>
     */
    private const PROPOSALS = [
        'BSEd' => ['cutpoints' => ['gwa' => [80, 85, 90], 'LOGIC' => [45, 60, 75], 'PROFILE_VERBAL' => [50, 65, 80], 'PROFILE_QUANT' => [45, 60, 75], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [50, 65, 80], 'LANGUAGE' => [50, 65, 80]], 'weights' => [20, 12, 16, 12, 10, 14, 11, 5], 'relationships' => [
            ['new', 'application-suggestions.shs', 'legacy-strand-gas', 'less', 'Broad academic preparation is a tentative curricular-context signal only; strand identity does not prove completed subjects.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'good', 'Humanities and communication coursework may overlap broad teacher preparation; an elective-cluster label is not proof of completion.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['transferee', 'application-suggestions.programs', 'program-secondary-education', 'highly', 'The source list identifies the general degree only; exact subjects, major, completion, curriculum vintage, and equivalence remain unknown.', ['https://ro11.ched.gov.ph/programs-inventory/']],
        ]],
        'BSEd-Eng' => ['cutpoints' => ['gwa' => [80, 85, 90], 'LOGIC' => [45, 60, 75], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [50, 65, 80], 'LANGUAGE' => [45, 60, 75]], 'weights' => [20, 10, 20, 8, 8, 12, 17, 5], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'highly', 'The documented cluster name suggests relevant humanities context, not the applicant’s selected electives or completed learning outcomes.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-humss', 'good', 'The historical strand has broad humanities/social-science context; English-specific subject completion is not established.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-secondary-education', 'good', 'General secondary-education identity does not identify the English major or establish specific language/literature coursework.', ['https://ro11.ched.gov.ph/programs-inventory/']],
        ]],
        'BSEd-Math' => ['cutpoints' => ['gwa' => [80, 85, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [45, 60, 75], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [40, 55, 70]], 'weights' => [20, 16, 8, 20, 12, 11, 8, 5], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-stem', 'highly', 'The published cluster label is a broad mathematics/science context only; actual electives and completion are unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-stem', 'highly', 'The legacy strand title names STEM but does not establish completed mathematics subjects or level.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-mathematics', 'highly', 'A general mathematics program identity suggests topical overlap; institution-specific subjects, completion, and equivalence are not known.', ['https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-48-s-2017.pdf']],
        ]],
        'BEEd' => ['cutpoints' => ['gwa' => [80, 85, 90], 'LOGIC' => [45, 60, 75], 'PROFILE_VERBAL' => [50, 65, 80], 'PROFILE_QUANT' => [45, 60, 75], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [50, 65, 80], 'LANGUAGE' => [50, 65, 80]], 'weights' => [20, 11, 16, 11, 9, 15, 13, 5], 'relationships' => [
            ['new', 'application-suggestions.shs', 'legacy-strand-gas', 'less', 'The broad academic pathway provides weak context only; it cannot establish elementary-education learning or completion.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'good', 'Literacy and humanities context may relate to broad elementary teaching, but a cluster label does not establish actual coursework.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['transferee', 'application-suggestions.programs', 'program-elementary-education', 'highly', 'The broad degree title matches elementary-education context; subjects, completion, and transfer equivalence remain unknown.', ['https://ro11.ched.gov.ph/programs-inventory/']],
        ]],
        'BPEd' => ['cutpoints' => ['gwa' => [80, 85, 90], 'LOGIC' => [45, 60, 75], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [45, 60, 75], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [45, 60, 75]], 'weights' => [20, 11, 11, 11, 18, 12, 12, 5], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-sports', 'highly', 'The cluster title suggests sports/health context but does not establish selected activities, fitness, or completed learning.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-track-sports', 'highly', 'Historical Sports Track identity is a tentative curricular-context signal, not evidence of applicant performance or qualification.', ['https://www.depedmisor.com/senior-high-school.html']],
            ['new', 'application-suggestions.shs', 'legacy-strand-stem', 'less', 'Authoring proposal: Moderate alignment for legacy STEM as broad science and research context rather than sports-specific preparation. This is an unreviewed judgment, not evidence of completed subjects, physical performance, qualification or validated individual fit.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-80-s.-2017.pdf']],
            ['transferee', 'application-suggestions.programs', 'program-elementary-education', 'less', 'Basis: provisional inference. Moderate contextual overlap between elementary teacher education and physical education/health learning areas is plausible. Missing evidence: institution-specific curriculum, course completion, and learner outcomes. This remains an editable unreviewed proposal; it does not establish a physical-education specialization, transfer equivalence, eligibility, or admission.', ['https://ro11.ched.gov.ph/programs-inventory/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-74-s.-2017.pdf', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-80-s.-2017.pdf']],
        ]],
        'BSBA' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [45, 60, 75]], 'weights' => [18, 14, 12, 17, 8, 12, 9, 10], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-business', 'highly', 'The elective-cluster title indicates broad business context, not which electives an applicant completed.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-abm', 'highly', 'The historical ABM identity suggests business context only; it does not establish course completion or attainment.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-business-administration', 'good', 'The broad BSBA identity is a tentative relationship; source list explicitly notes institution-specific majors and unknown completed subjects.', ['https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-17-s-2017.pdf']],
        ]],
        'BSEntrep' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [45, 60, 75]], 'weights' => [18, 13, 13, 15, 8, 11, 12, 10], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-business', 'highly', 'The cluster title has broad enterprise context, but actual electives and completed learning remain unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-abm', 'good', 'Historical ABM identity may provide broad business context but cannot establish entrepreneurship-specific preparation.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-entrepreneurship', 'good', 'Basis: provisional inference. The source identity names the same degree domain as BSEntrep, so several entrepreneurship and venture-creation areas plausibly align; institution-specific curriculum and completed courses are not identified. Missing evidence: source curriculum, learner transcript, course outcomes, and curriculum vintage. This is not course equivalence, eligibility, or admission.', ['https://ro11.ched.gov.ph/programs-inventory/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-18-s-2017.pdf']],
        ]],
        'BPA' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [45, 60, 75]], 'weights' => [18, 14, 15, 13, 8, 12, 11, 9], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'good', 'The broad humanities/social-science context may overlap public-service study; elective completion is unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-humss', 'highly', 'The strand title provides broad social-science context only and cannot prove completed governance or public-administration subjects.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-business-administration', 'less', 'Basis: provisional inference. Business administration may share management, budgeting, finance, and organizational foundations with public administration, but public-sector course overlap is limited and no completed courses are identified. Missing evidence: institution-specific curricula, learner transcript, and course outcomes. This is not transfer equivalence, eligibility, or admission.', ['https://ro11.ched.gov.ph/programs-inventory/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-17-s-2017.pdf', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-No.06-s2010.pdf']],
        ]],
        'BSIT' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [45, 60, 75]], 'weights' => [18, 15, 9, 16, 14, 12, 11, 5], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-techpro-ict', 'highly', 'The cluster label suggests computing context only; selection, course completion, and demonstrated skill are unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-tvl-ict-css-nc2', 'good', 'The specialization title suggests technical-computing context but does not establish credential completion or equivalent college learning.', ['https://www.deped.gov.ph/wp-content/uploads/2019/01/revised-list-of-TVL-specializations.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-stem', 'good', 'Authoring proposal: Strong alignment for legacy STEM mathematics and research context in a computing-program comparison. This is an unreviewed judgment, not an ICT specialization, course equivalence, verified competency or validated individual fit.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-no.-25-s.-2015.pdf']],
            ['transferee', 'application-suggestions.programs', 'program-information-technology', 'highly', 'This source-qualified identity is a regional program suggestion; it remains distinct from offered-program code BSIT and proves no course completion.', ['https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-no.-25-s.-2015.pdf']],
        ]],
        'BSMath' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [40, 55, 70], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [40, 55, 70]], 'weights' => [18, 18, 7, 19, 12, 10, 8, 8], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-stem', 'highly', 'The elective-cluster title indicates broad quantitative/science context only; actual courses are unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-stem', 'highly', 'The historical STEM strand title is broad context and does not prove completion of advanced mathematics subjects.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-mathematics', 'highly', 'A regional program-title suggestion supports topical context only; exact institution, curriculum, completed courses, and equivalence are unknown.', ['https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-48-s-2017.pdf']],
        ]],
        'BA-EL' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [45, 60, 75], 'PROFILE_VERBAL' => [40, 55, 70], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [40, 55, 70]], 'weights' => [18, 10, 19, 8, 8, 12, 18, 7], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'highly', 'The broad cluster name is a curricular-context hypothesis; selected electives and language-course completion are unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-humss', 'good', 'The humanities/social-science strand offers broad context but does not establish English-language subject completion.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-secondary-education', 'less', 'Basis: provisional inference. General secondary teacher preparation may share communication and language-pedagogy foundations with English language studies, but the source title does not identify an English major or completed language courses. Missing evidence: source major, curriculum, learner transcript, and outcomes. This is not course equivalence, eligibility, or admission.', ['https://ro11.ched.gov.ph/programs-inventory/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-75-s.-2017.pdf', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-24-s-2017.pdf']],
        ]],
        'BA-Psych' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [40, 55, 70], 'LANGUAGE' => [45, 60, 75]], 'weights' => [18, 12, 13, 15, 8, 15, 10, 9], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'good', 'The cluster title suggests broad behavioral/social context only; no completed psychology coursework is implied.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-humss', 'highly', 'The strand name indicates broad humanities/social-science context but not psychology subjects or measured aptitude.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-business-administration', 'less', 'Basis: provisional inference. Business administration may include organizational behavior, human resources, and applied research relevant to psychology, but the source title does not establish psychology coursework or completion. Missing evidence: source curriculum, learner transcript, and course outcomes. This is not transfer equivalence, eligibility, or admission.', ['https://ro11.ched.gov.ph/programs-inventory/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-17-s-2017.pdf', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-34-s-2017.pdf']],
        ]],
        'BASS' => ['cutpoints' => ['gwa' => [78, 84, 90], 'LOGIC' => [40, 55, 70], 'PROFILE_VERBAL' => [45, 60, 75], 'PROFILE_QUANT' => [40, 55, 70], 'SPATIAL' => [40, 55, 70], 'MEMORY' => [45, 60, 75], 'LANGUAGE' => [45, 60, 75]], 'weights' => [18, 13, 15, 12, 8, 12, 13, 9], 'relationships' => [
            ['new', 'application-suggestions.shs', 'current-cluster-academic-arts-humanities', 'highly', 'The cluster title indicates broad social-science/humanities context only; elective selection and completion are unknown.', ['https://www.deped.gov.ph/wp-content/uploads/SSHS-Key-Features.pdf']],
            ['new', 'application-suggestions.shs', 'legacy-strand-humss', 'highly', 'The strand title suggests broad social-science context but cannot evidence applicant coursework or attainment.', ['https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/']],
            ['transferee', 'application-suggestions.programs', 'program-secondary-education', 'less', 'Basis: provisional inference. General secondary teacher preparation may share social-science teaching and community-learning foundations with BASS, but the source title does not identify a social-science major or completed courses. Missing evidence: source major, curriculum, learner transcript, and outcomes. This is not course equivalence, eligibility, or admission.', ['https://ro11.ched.gov.ph/programs-inventory/', 'https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-75-s.-2017.pdf', 'https://drive.google.com/file/d/1CSY2tm8nBZWLq9Kl0ZkuETf7MbJ2qSoY/view?usp=sharing']],
        ]],
    ];

    /** @return array{draft_proposal:array<string,mixed>,categories:array<string,array<string,array{from:int,to:int}>>,weights:array<string,float>,education_relationship_proposals:list<array<string,mixed>>} */
    public function forProgram(string $programCode): array
    {
        $program = collect((new TagudinUndergraduateCatalog)->programs())->firstWhere('code', $programCode);
        $proposal = self::PROPOSALS[$programCode] ?? null;
        if ($program === null || $proposal === null) {
            throw new InvalidArgumentException('No unreviewed CMI defaults exist for the requested catalog program.');
        }

        $packagePath = base_path('database/cmi-draft-demonstration-package.json');
        $package = json_decode((string) file_get_contents($packagePath), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($package) || ! is_array($package['program_evidence'] ?? null)) {
            throw new RuntimeException('The CMI proposal evidence package is unavailable or malformed.');
        }
        $evidence = collect($package['program_evidence'])->firstWhere('program_code', $programCode);
        if (! is_array($evidence)) {
            throw new RuntimeException('The CMI proposal package has no source record for this offered program.');
        }

        $categories = [];
        foreach (self::CATEGORY_ORDER as $index => $category) {
            foreach (self::METRICS as $metric) {
                $points = $proposal['cutpoints'][$metric];
                $minimum = $metric === 'gwa' ? 50 : 0;
                $categories[$category][$metric] = [
                    'from' => $index === 0 ? $minimum : $points[$index - 1],
                    'to' => $index === 3 ? 100 : $points[$index],
                ];
            }
        }

        $weights = array_combine([...self::METRICS, 'education_fit'], array_map(static fn (int $weight): float => $weight / 100, $proposal['weights']));
        $sources = $this->sourceRecords($package, $evidence);
        $relationships = array_map(function (array $relationship): array {
            [$pathway, $namespace, $key, $category, $rationale, $sources] = $relationship;
            $namespace = str_replace('application-suggestions.', 'application-suggestions.json#', $namespace);

            return [
                'pathway' => $pathway,
                'source_namespace' => $namespace,
                'source_key' => $key,
                'category' => $category,
                'status' => 'unreviewed',
                'rationale' => $rationale,
                'sources' => $sources,
                'assumptions' => [
                    'This is a proposed relationship for an editable aggregate profile, not a claim about any named applicant.',
                    'Exact source identity is preserved; no offered-program code, similar display name, strand, cluster, or specialization is substituted for another identity.',
                    'Prior completion, course equivalence, curriculum vintage, and individual attainment are unknown unless separately verified from authoritative records.',
                    'ALS, unknown, and unlisted identities receive no inferred relationship or penalty.',
                ],
            ];
        }, $proposal['relationships']);

        $sourcePackage = $this->educationSourcePackage();
        $shsNamespace = $sourcePackage['shs_manifest']['source_namespace'];
        $shsKeys = array_values($sourcePackage['shs_manifest']['values']);
        $relationships = array_values(array_filter(
            $relationships,
            static fn (array $relationship): bool => ! (
                $relationship['pathway'] === 'new'
                && $relationship['source_namespace'] === $shsNamespace
                && in_array($relationship['source_key'], $shsKeys, true)
            ),
        ));
        $relationships = [
            ...$relationships,
            ...$this->educationRelationshipProposals($programCode, $sourcePackage),
        ];

        return [
            'draft_proposal' => [
                'identity' => 'cmi-unreviewed-default-v1:'.$programCode,
                'version' => 1,
                'status' => 'unreviewed',
                'program_code' => $programCode,
                'sources' => $sources,
                'assumptions' => [
                    'Curriculum evidence describes standards, sample areas, or cited program documents; it does not establish current local implementation or an individual applicant’s completed subjects.',
                    'Every category label, numeric threshold, and generation weight is an editable authoring judgment, not a researched psychometric fact, validated benchmark, eligibility rule, or admission decision.',
                    'Curricular support is the rationale for which metrics/education identities may be considered; it does not validate numeric cutoffs or relative weights.',
                    'GWA proposal uses the existing normalized 50–100 input range. Aptitude proposals use the existing normalized 0–100 metric values in their exact metric units; no cross-instrument conversion is implied.',
                    'No relationship establishes completion, transfer credit, equivalence, competency, or individual fit. Preserve exact namespace/key and same-name source collisions.',
                    'ALS and unknown/not-listed identities remain unknown; no named applicant receives invented subject completion.',
                    'Bands use lower-inclusive, upper-exclusive cutoffs; 100 is included in highly. Shared adjacent endpoints remain as generator boundaries, so a value exactly on a cutoff belongs to the band starting at that value.',
                    'Synthetic-quarter generation mechanics and its toy target are not part of curricular rationale or researched evidence.',
                    $this->numericAssumption($programCode),
                ],
                'rationale' => $this->rationale($programCode, $evidence),
            ],
            'categories' => $categories,
            'weights' => $weights,
            'education_relationship_proposals' => $relationships,
        ];
    }

    /** @param array<string,mixed> $package @param array<string,mixed> $evidence @return list<array{url:string,title?:string}> */
    private function sourceRecords(array $package, array $evidence): array
    {
        $sources = self::PROGRAM_SOURCES[$evidence['program_code']] ?? [];
        $sources[] = ['url' => (string) ($package['offering_source'] ?? ''), 'title' => 'ISPSC official academic offerings'];
        preg_match_all('~https?://[^\s)\]]+~', (string) ($evidence['evidence_row_markdown'] ?? ''), $matches);
        foreach ($matches[0] ?? [] as $url) {
            $url = rtrim($url, '.,');
            if (! in_array($url, array_column($sources, 'url'), true)) {
                $sources[] = ['url' => $url];
            }
        }

        return array_values(array_filter($sources, static fn (array $source): bool => $source['url'] !== ''));
    }

    /** @param array<string,mixed> $evidence */
    private function rationale(string $programCode, array $evidence): string
    {
        $context = trim(strip_tags((string) ($evidence['evidence_row_markdown'] ?? '')));
        $context = preg_replace('/\s+/', ' ', $context) ?? '';
        $separator = strpos($context, '|');
        $end = $separator === false ? strlen($context) : $separator;
        $second = strpos($context, '|', $end + 1);
        $third = $second === false ? false : strpos($context, '|', $second + 1);
        $curriculum = $third === false ? $context : trim(substr($context, $second + 1, $third - $second - 1));

        return 'For '.$programCode.', the source-backed curricular context is: '.$curriculum.' These topics justify considering this program’s listed domain when drafting a human-editable proposal only; they do not supply or validate the numeric thresholds or weights. '.$this->evidenceCaveat($programCode);
    }

    private function numericAssumption(string $programCode): string
    {
        return match ($programCode) {
            'BSEd' => 'Editable numeric judgment: GWA is assigned 20% and verbal/language/memory together 41% to emphasize broad academic, communication, and recall domains; every threshold and percentage is an unvalidated authoring choice, not a teacher-success finding.',
            'BSEd-Eng' => 'Editable numeric judgment: verbal and language are assigned 37% together, with GWA at 20%, to reflect the cited communication/language curriculum topics; cutoffs and weights are not empirical norms or evidence of English-teaching aptitude.',
            'BSEd-Math' => 'Editable numeric judgment: quantitative and logic receive 36% together, with spatial at 12%, to reflect cited mathematical reasoning topics; these proportions and all thresholds are subjective proposals, not validated selection criteria.',
            'BEEd' => 'Editable numeric judgment: verbal, memory, and language receive 44% together, with GWA at 20%, as a broad-literacy/learning proposal for a generalist degree; no source establishes these numeric values or a competency threshold.',
            'BPEd' => 'Editable numeric judgment: spatial receives 18% and GWA 20%; the source describes movement/fitness education, but these proxy weights and thresholds do not measure physical performance or qualification.',
            'BSBA' => 'Editable numeric judgment: quantitative and logic receive 31% together, verbal 12%, and education_fit 10%; cited business topics motivate the dimensions only, not their chosen magnitudes or cutoffs.',
            'BSEntrep' => 'Editable numeric judgment: quantitative, logic, and language receive 40% together and education_fit 10%; these proportions are authoring choices only, especially given the package’s inconsistent local plan evidence.',
            'BPA' => 'Editable numeric judgment: logic, verbal, and quantitative receive 42% together and education_fit 9%; public-governance topics suggest dimensions to consider, not verified weights or standards.',
            'BSIT' => 'Editable numeric judgment: logic, quantitative, and spatial receive 45% together and education_fit 5%; computing topics motivate this tentative emphasis but do not establish those score thresholds as required skills.',
            'BSMath' => 'Editable numeric judgment: logic and quantitative receive 37% together and education_fit 8%; cited mathematics topics motivate a quantitative emphasis only, not its scale, cutoff, or predictive validity.',
            'BA-EL' => 'Editable numeric judgment: verbal and language receive 37% together, GWA 18%, and education_fit 7%; language-study topics motivate the selected dimensions but do not substantiate the numbers.',
            'BA-Psych' => 'Editable numeric judgment: quantitative and memory receive 30% together, with logic 12% and education_fit 9%; cited behavioral-science/research topics motivate dimensions only, not their cutoffs or relative importance.',
            'BASS' => 'Editable numeric judgment: verbal, logic, and quantitative receive 40% together and education_fit 9%; cited social-research topics motivate these dimensions, but no program-specific national PSG or numeric validation was identified.',
            default => throw new InvalidArgumentException('No numeric proposal rationale exists for this catalog program.'),
        };
    }

    private function evidenceCaveat(string $programCode): string
    {
        return match ($programCode) {
            'BSEntrep' => 'The package flags the linked local plan as internally inconsistent; relationship categories remain unknown where that limitation prevents a defensible proposal.',
            'BASS' => 'The package reports no identified program-specific national PSG; rationale is limited to the cited local curriculum document.',
            'BPA' => 'The catalog identity remains Bachelor in Public Administration; do not merge it with similarly named source records.',
            default => 'National standards/sample areas and local source material are not proof that a particular applicant completed any subject or that the present local curriculum implements every cited area.',
        };
    }

    /** @return array<string,mixed> */
    private function educationSourcePackage(): array
    {
        return $this->educationSourcePackageCache ??= $this->educationCatalogSourcePackage->loadAndValidate();
    }

    /** @return array<string,mixed> */
    private function educationAlignmentReviews(): array
    {
        if ($this->educationAlignmentReviewsCache === null) {
            $path = base_path('database/data/cmi-education-alignment-reviews.json');
            $reviews = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($reviews)) {
                throw new RuntimeException('The CMI education alignment review inventory is malformed.');
            }
            $this->educationAlignmentReviewsCache = $reviews;
        }

        return $this->educationAlignmentReviewsCache;
    }

    /**
     * @param  array<string,mixed>  $sourcePackage
     * @return list<array<string,mixed>>
     */
    private function educationRelationshipProposals(string $programCode, array $sourcePackage): array
    {
        $reviews = $this->educationAlignmentReviews();
        if (! $this->educationMappingValidated) {
            $this->validateEducationMappingInventory($reviews, $sourcePackage);
            $this->educationMappingValidated = true;
        }

        $proposals = [];
        $shsManifest = $sourcePackage['shs_manifest'];
        foreach ($reviews['shs_reviews'] as $sourceReview) {
            $review = $sourceReview['target_reviews'][$programCode] ?? null;
            if (! is_array($review)) {
                throw new RuntimeException("The CMI SHS review for [{$programCode}] is missing.");
            }

            $proposals[] = $this->educationRelationshipProposal(
                'new',
                $shsManifest['source_namespace'],
                $sourceReview['source_key'],
                "SHS identity “{$sourceReview['intake_value']}”",
                $review,
                $programCode,
            );
        }

        $titleReviews = [];
        foreach ($reviews['title_reviews'] as $titleReview) {
            $titleReviews[$titleReview['title']] = $titleReview;
        }
        foreach ($sourcePackage['records'] as $record) {
            $titleReview = $titleReviews[$record['title']] ?? null;
            $review = is_array($titleReview)
                ? ($titleReview['target_reviews'][$programCode] ?? null)
                : null;
            if (! is_array($review)) {
                throw new RuntimeException("The CMI HEIDA review for [{$record['source_namespace']}/{$record['source_key']}] is missing.");
            }

            $proposals[] = $this->educationRelationshipProposal(
                'transferee',
                $record['source_namespace'],
                $record['source_key'],
                "HEIDA title “{$record['title']}” in {$record['source_region']}",
                $review,
                $programCode,
                $record['source_url'],
            );
        }

        return $proposals;
    }

    /**
     * @param  array<string,mixed>  $matrix
     * @param  array<string,mixed>  $sourcePackage
     */
    private function validateEducationMappingInventory(array $matrix, array $sourcePackage): void
    {
        $programCodes = array_column((new TagudinUndergraduateCatalog)->programs(), 'code');
        $expectedPairs = count($programCodes) * ($sourcePackage['shs_count'] + $sourcePackage['record_count']);
        $matrixShsKeys = array_column($matrix['shs_reviews'] ?? [], 'source_key');
        $manifestShsKeys = array_values($sourcePackage['shs_manifest']['values']);
        $matrixHeidaTitles = array_column($matrix['title_reviews'] ?? [], 'title');
        $sourceHeidaTitles = array_values(array_unique(array_column($sourcePackage['records'], 'title')));
        sort($matrixShsKeys);
        sort($manifestShsKeys);
        sort($matrixHeidaTitles);
        sort($sourceHeidaTitles);

        if (($matrix['schema_version'] ?? null) !== 1
            || ($matrix['target_programs'] ?? null) !== $programCodes
            || $expectedPairs !== 7332
            || ($matrix['counts']['expected_pairs'] ?? null) !== $expectedPairs
            || ($matrix['counts']['unassigned_pairs'] ?? null) !== 0
            || count($matrix['shs_reviews'] ?? []) !== $sourcePackage['shs_count']
            || $matrixShsKeys !== $manifestShsKeys
            || count($matrix['title_reviews'] ?? []) !== count($sourceHeidaTitles)
            || $matrixHeidaTitles !== $sourceHeidaTitles) {
            throw new RuntimeException('The CMI education alignment review inventory does not match the exact current source packages.');
        }
    }

    /**
     * @param  array<string,mixed>  $review
     * @return array<string,mixed>
     */
    private function educationRelationshipProposal(
        string $pathway,
        string $sourceNamespace,
        string $sourceKey,
        string $sourceDescription,
        array $review,
        string $programCode,
        ?string $sourceUrl = null,
    ): array {
        $category = $review['category'] ?? null;
        $basisLabels = [
            'cited_curriculum' => 'cited curriculum',
            'general_domain_knowledge' => 'general domain knowledge',
            'provisional_inference' => 'provisional inference',
        ];
        $basis = $review['basis'] ?? null;
        $rationale = trim((string) ($review['rationale'] ?? ''));
        $missingEvidence = trim((string) ($review['missing_evidence'] ?? ''));
        if (! in_array($category, self::CATEGORY_ORDER, true)
            || ! is_string($basis)
            || ! isset($basisLabels[$basis])
            || $rationale === ''
            || $missingEvidence === '') {
            throw new RuntimeException("The CMI education review for [{$programCode}/{$sourceNamespace}/{$sourceKey}] is incomplete.");
        }

        $sources = [...($review['sources'] ?? []), ...array_column(self::PROGRAM_SOURCES[$programCode] ?? [], 'url')];
        if ($sourceUrl !== null) {
            array_unshift($sources, $sourceUrl);
        }
        $sources = array_values(array_unique(array_filter(
            $sources,
            static fn (mixed $source): bool => is_string($source) && $source !== '',
        )));
        if ($sources === []) {
            throw new RuntimeException("The CMI education review for [{$programCode}/{$sourceNamespace}/{$sourceKey}] has no citation.");
        }

        return [
            'pathway' => $pathway,
            'source_namespace' => $sourceNamespace,
            'source_key' => $sourceKey,
            'category' => $category,
            'status' => 'unreviewed',
            'rationale' => 'Basis: '.$basisLabels[$basis].'. '.$sourceDescription.' Compared with '.$programCode.': '.$rationale.' Missing evidence: '.$missingEvidence.' This remains an editable unreviewed proposal; it does not establish applicant course completion, transfer credit/equivalence, eligibility, or an admission decision.',
            'sources' => $sources,
            'assumptions' => [
                'The tier is an editable authoring proposal, not a researched psychometric fact or applicant-course record.',
                'The basis label distinguishes cited curriculum, general domain knowledge, and provisional inference; citations do not prove an applicant completed a course.',
                'Low means limited alignment, not missing evidence, an unknown state, or a penalty.',
                'No relationship establishes course completion, transfer equivalence, eligibility, or an admission decision.',
            ],
        ];
    }
}

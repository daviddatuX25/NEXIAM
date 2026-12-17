<?php

declare(strict_types=1);

namespace App\Support\Media;

enum ManagedAssetFamily: string
{
    case ApplicantEvidence = 'applicant_evidence';
    case CatalogReferenceSample = 'catalog_reference_sample';
}

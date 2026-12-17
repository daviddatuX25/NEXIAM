<?php

declare(strict_types=1);

namespace App\ResultSheet\Enums;

enum ResultSheetSignatoryPosition: string
{
    case GuidanceCounselor = 'guidance_counselor';
    case TestingCoordinator = 'testing_coordinator';
    case Dean = 'dean';
    case Registrar = 'registrar';
    case VpAcademicAffairs = 'vp_academic_affairs';
    case CampusDirector = 'campus_director';
    case CollegePresident = 'college_president';

    public function label(): string
    {
        return match ($this) {
            self::GuidanceCounselor => 'Guidance Counselor',
            self::TestingCoordinator => 'Testing Coordinator',
            self::Dean => 'Dean',
            self::Registrar => 'Registrar',
            self::VpAcademicAffairs => 'VP Academic Affairs',
            self::CampusDirector => 'Campus Director',
            self::CollegePresident => 'College President',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $position): string => $position->value, self::cases());
    }
}

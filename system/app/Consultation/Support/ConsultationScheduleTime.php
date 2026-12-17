<?php

namespace App\Consultation\Support;

use DateTimeImmutable;
use DateTimeZone;

class ConsultationScheduleTime
{
    public const INSTITUTION_TIMEZONE = 'Asia/Manila';

    public static function toStoredInstant(string $value): string
    {
        if (preg_match('/(?:Z|[+-]\d{2}:?\d{2})$/i', $value) === 1) {
            try {
                $date = new DateTimeImmutable($value);
            } catch (\Exception) {
                return $value;
            }

            return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sP');
        }

        $format = match (true) {
            preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value) === 1 => '!Y-m-d\TH:i',
            preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/D', $value) === 1 => '!Y-m-d\TH:i:s',
            default => null,
        };

        if ($format === null) {
            return $value;
        }

        $date = DateTimeImmutable::createFromFormat($format, $value, new DateTimeZone(self::INSTITUTION_TIMEZONE));
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return $value;
        }

        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sP');
    }
}

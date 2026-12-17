<?php

namespace App\AdmissionEngine\Support;

final class ProductionDemoProfileEquivalence
{
    public static function same(mixed $source, mixed $target): bool
    {
        if ((is_int($source) || is_float($source)) && (is_int($target) || is_float($target))) {
            return is_finite((float) $source) && is_finite((float) $target) && $source == $target;
        }
        if (! is_array($source) || ! is_array($target)) {
            return $source === $target;
        }
        if (count($source) !== count($target)) {
            return false;
        }
        $sourceKeys = array_keys($source);
        $targetKeys = array_keys($target);
        sort($sourceKeys, SORT_STRING);
        sort($targetKeys, SORT_STRING);
        if ($sourceKeys !== $targetKeys) {
            return false;
        }
        foreach ($source as $key => $value) {
            if (! self::same($value, $target[$key])) {
                return false;
            }
        }

        return true;
    }
}

<?php

namespace MimicAk\ShipwayPhpSdk\Support;

/**
 * Helpers for reading Shipway API payloads defensively.
 *
 * Shipway is inconsistent about the shape of many fields: the same key can come
 * back as an object, a list, a plain string, a number, a boolean, or null
 * depending on the outcome (e.g. `awb_response` is an object on success but a
 * plain message string when AWB assignment fails). These helpers normalise such
 * values so response models never hit a TypeError while hydrating.
 */
final class Payload
{
    /**
     * Return the value if it is an array, otherwise null.
     */
    public static function arrayOrNull(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }

    /**
     * Return the value if it is an array, otherwise an empty array.
     */
    public static function arrayOrEmpty(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * Keep only the array items of a list (drops scalars/null), re-indexed.
     */
    public static function listOfArrays(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }

    /**
     * Convert a scalar to a string; null/empty/arrays become null.
     */
    public static function stringOrNull(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value) || is_bool($value)) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    /**
     * Turn any message-like value into a readable string.
     *
     * Strings and numbers are returned as-is, lists of messages are joined with
     * "; ", associative arrays are flattened to their values, and booleans/null
     * become an empty string.
     */
    public static function message(mixed $value): string
    {
        if ($value === null || is_bool($value)) {
            return '';
        }

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        if (is_array($value)) {
            $parts = [];
            array_walk_recursive($value, function ($item) use (&$parts) {
                if (is_scalar($item) && !is_bool($item) && trim((string) $item) !== '') {
                    $parts[] = trim((string) $item);
                }
            });

            return implode('; ', array_unique($parts));
        }

        return '';
    }

    /**
     * Interpret Shipway's assorted truthy values ("success", "true", "1", 1, true).
     */
    public static function bool(mixed $value, bool $default = false): bool
    {
        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            $normalised = strtolower(trim($value));
            if (in_array($normalised, ['', '0', 'false', 'no', 'fail', 'failed', 'failure', 'error'], true)) {
                return false;
            }

            return true;
        }

        return (bool) $value;
    }
}

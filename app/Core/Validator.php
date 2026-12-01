<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side validation. Rules are pipe-separated strings:
 *   'required|email|max:190' (max/min = length), 'nullable|int|minval:1|maxval:50' (value), 'in:a,b,c', 'date', 'time', 'phone', 'url', 'slug', 'bool', 'money'
 * Returns ['field' => 'message', ...] (empty when valid).
 */
final class Validator
{
    public static function make(array $data, array $rules, array $labels = []): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $rulesList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $empty = $value === null || $value === '' || $value === [];

            if (in_array('nullable', $rulesList, true) && $empty) {
                continue;
            }

            foreach ($rulesList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $error = self::check($name, $param, $value, $empty, $label);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
        }
        return $errors;
    }

    private static function check(string $rule, ?string $param, mixed $value, bool $empty, string $label): ?string
    {
        if ($rule === 'required') {
            return $empty ? "$label is required." : null;
        }
        if ($rule === 'accepted') {
            return in_array($value, ['1', 1, true, 'on', 'yes'], true) ? null : "Please confirm: $label.";
        }
        if ($empty || $rule === 'nullable') {
            return null;
        }
        if (is_array($value) && !in_array($rule, ['array', 'max_items'], true)) {
            return "$label is not valid.";
        }
        $str = is_scalar($value) ? (string) $value : '';

        return match ($rule) {
            'email' => filter_var($str, FILTER_VALIDATE_EMAIL) && mb_strlen($str) <= 190 ? null : "Enter a valid email address.",
            'max' => mb_strlen($str) > (int) $param ? "$label must be $param characters or fewer." : null,
            'min' => mb_strlen($str) < (int) $param ? "$label must be at least $param characters." : null,
            'maxval' => !is_numeric($str) || (float) $str > (float) $param ? "$label must be at most $param." : null,
            'minval' => !is_numeric($str) || (float) $str < (float) $param ? "$label must be at least $param." : null,
            'int' => filter_var($str, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
            'numeric' => is_numeric($str) ? null : "$label must be a number.",
            'money' => preg_match('/^\d{1,7}(\.\d{1,2})?$/', $str) ? null : "$label must be an amount like 85 or 85.00.",
            'in' => in_array($str, explode(',', (string) $param), true) ? null : "$label is not a valid choice.",
            'date' => self::validDate($str) ? null : "$label must be a valid date.",
            'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d(:00)?$/', $str) ? null : "$label must be a valid time.",
            'datetime' => strtotime($str) !== false ? null : "$label must be a valid date and time.",
            'phone' => preg_match('/^[0-9+().\-\s]{7,25}$/', $str) && preg_match_all('/\d/', $str) >= 7 ? null : "Enter a valid phone number.",
            'url' => filter_var($str, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $str) ? null : "$label must be a full web address starting with https://",
            'slug' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $str) ? null : "$label may contain only lowercase letters, numbers and hyphens.",
            'bool' => in_array($str, ['0', '1', 'on', 'true', 'false'], true) ? null : "$label is not valid.",
            'postal' => preg_match('/^[A-Za-z]\d[A-Za-z][ -]?\d[A-Za-z]\d$|^\d{5}(-\d{4})?$/', $str) ? null : "Enter a valid postal code.",
            'array' => is_array($value) ? null : "$label is not valid.",
            'hexcolor' => preg_match('/^#[0-9a-f]{6}$/i', $str) ? null : "$label must be a colour like #7a8b6f.",
            default => throw new \LogicException("Unknown validation rule: $rule"),
        };
    }

    private static function validDate(string $v): bool
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v;
    }
}

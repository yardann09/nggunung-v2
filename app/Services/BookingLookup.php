<?php
declare(strict_types=1);
namespace App\Services;

/** Pure, shared input checks for the public booking-status lookup. */
final class BookingLookup
{
    public static function code(mixed $value): ?string
    {
        if (!is_string($value)) return null;
        $code = strtoupper(trim($value));
        return preg_match('/^NGG-[0-9]{8}-[0-9]{4}$/D', $code) === 1 ? $code : null;
    }

    public static function credential(mixed $value): ?array
    {
        if (!is_string($value)) return null;
        $value = trim($value);
        if ($value === '' || strlen($value) > 191) return null;
        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return ['type' => 'email', 'value' => strtolower($value)];
        }
        if (strlen($value) <= 25 && preg_match('/^\+?[0-9\s().-]{8,25}$/D', $value)) {
            $digits = preg_replace('/[^0-9]/', '', $value);
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                return ['type' => 'phone', 'value' => $digits];
            }
        }
        return null;
    }

    /** No contact value should appear in the URL, status response, or error log. */
    public static function matches(?array $input, ?string $email, ?string $phone): bool
    {
        if ($input === null) return false;
        if ($input['type'] === 'email' && $email !== null) {
            return hash_equals(strtolower(trim($email)), $input['value']);
        }
        if ($input['type'] === 'phone' && $phone !== null) {
            return hash_equals(preg_replace('/[^0-9]/', '', $phone), $input['value']);
        }
        return false;
    }

    public static function verifiedSession(?array $grant, int $id, int $now): bool
    {
        return is_array($grant) && ($grant['id'] ?? null) === $id
            && is_int($grant['until'] ?? null) && $grant['until'] >= $now;
    }

    public static function allowAttempt(array $attempts, int $now): array
    {
        $recent = array_values(array_filter($attempts,
            static fn($t): bool => is_int($t) && $t > $now - 600));
        return ['allowed' => count($recent) < 5, 'recent' => $recent];
    }
}

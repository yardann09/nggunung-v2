<?php
declare(strict_types=1);
namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Validasi Fase 4A; gunakan kembali RentalDates agar aturan tanggal tunggal. */
final class BookingRules
{
    public static function intent(array $input): array
    {
        $id = $input['product_id'] ?? null;
        $qty = $input['qty'] ?? null;
        $start = $input['start'] ?? null;
        $end = $input['end'] ?? null;
        if (!is_string($id) && !is_int($id)) throw new InvalidArgumentException('Pilih perlengkapan dari katalog.');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', (string)$id)) throw new InvalidArgumentException('ID perlengkapan tidak valid.');
        if (!is_string($qty) && !is_int($qty)) throw new InvalidArgumentException('Masukkan jumlah unit.');
        if (!preg_match('/^(?:[1-9]|10)$/D', (string)$qty)) throw new InvalidArgumentException('Jumlah harus 1–10 unit.');
        if (!is_string($start) || !is_string($end)) throw new InvalidArgumentException('Masukkan tanggal mulai dan selesai.');
        $dates = RentalDates::validate($start, $end);
        return ['product_id'=>(int)$id, 'qty'=>(int)$qty, 'start'=>$dates['start'], 'end'=>$dates['end'], 'days'=>$dates['days']];
    }

    public static function contact(array $input): array
    {
        $name = $input['contact_name'] ?? null;
        $email = $input['email'] ?? null;
        $phone = $input['phone'] ?? null;
        if (!is_string($name) || !is_string($email) || !is_string($phone)) throw new InvalidArgumentException('Data kontak tidak valid.');
        $name = trim($name); $email = strtolower(trim($email)); $phone = trim($phone);
        $len = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($len < 2 || $len > 120) throw new InvalidArgumentException('Nama kontak harus 2–120 karakter.');
        if ($email !== '' && (strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL))) throw new InvalidArgumentException('Format email tidak valid.');
        if ($phone !== '' && !preg_match('/^\+?[0-9\s().-]{8,25}$/D', $phone)) throw new InvalidArgumentException('Nomor telepon tidak valid.');
        if ($email === '' && $phone === '') throw new InvalidArgumentException('Isi setidaknya email atau telepon.');
        return ['contact_name'=>$name, 'email'=>$email === '' ? null : $email, 'phone'=>$phone === '' ? null : $phone];
    }

    public static function amount(int $dailyPrice, int $qty, int $days): int
    {
        if ($dailyPrice < 0 || $qty < 1 || $qty > 10 || $days < 1 || $days > 30 || ($dailyPrice > 0 && $dailyPrice > intdiv(PHP_INT_MAX, $qty * $days))) {
            throw new InvalidArgumentException('Estimasi biaya tidak valid.');
        }
        return $dailyPrice * $qty * $days;
    }

    public static function dueUtc(string $endDate): array
    {
        $local = new DateTimeImmutable($endDate.' 17:00:00', new DateTimeZone('Asia/Jakarta'));
        $utc = new DateTimeZone('UTC');
        return [$local->setTimezone($utc)->format('Y-m-d H:i:s'), $local->modify('+1 hour')->setTimezone($utc)->format('Y-m-d H:i:s')];
    }
}

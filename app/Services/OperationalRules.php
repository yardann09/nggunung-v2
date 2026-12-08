<?php
declare(strict_types=1);
namespace App\Services;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Semua jam operasional menggunakan Asia/Jakarta; timestamp DB UTC. */
final class OperationalRules
{
    public static function jakarta(string $utc): DateTimeImmutable
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'));
    }
    public static function withinHours(string $utc, bool $specialAppointment = false): bool
    {
        $local = self::jakarta($utc);
        $clock = $local->format('H:i:s');
        return ($clock >= '08:00:00' && $clock <= '17:00:00')
            || ($specialAppointment && $clock > '17:00:00' && $clock <= '18:00:00');
    }
    public static function canPickup(string $utc, string $start, string $end): bool
    {
        $local = self::jakarta($utc)->format('Y-m-d');
        return $local >= $start && $local <= $end && self::withinHours($utc);
    }
    public static function validateCondition(array $allocations, array $damage, array $missing, array $notes): array
    {
        if (!$allocations) throw new InvalidArgumentException('Alokasi booking tidak ditemukan.');
        $result = [];
        foreach ($allocations as $item) {
            $id=(int)$item['id']; $allocated=(int)$item['allocated_units'];
            $numbers=[];
            foreach (['damaged'=>$damage,'missing'=>$missing] as $key=>$source) {
                $raw=$source[$id] ?? $source[(string)$id] ?? '0';
                if (!is_scalar($raw) || !preg_match('/^(0|[1-9][0-9]*)$/D', (string)$raw)) {
                    throw new InvalidArgumentException('Jumlah rusak/hilang harus bilangan bulat tidak negatif.');
                }
                $numbers[$key]=(int)$raw;
            }
            $broken=$numbers['damaged']; $lost=$numbers['missing'];
            if ($broken+$lost>$allocated) throw new InvalidArgumentException('Jumlah rusak dan hilang melebihi unit dialokasikan.');
            $text=$notes[$id] ?? $notes[(string)$id] ?? '';
            if (!is_string($text) || (function_exists('mb_strlen')?mb_strlen(trim($text),'UTF-8'):strlen(trim($text)))>500) {
                throw new InvalidArgumentException('Catatan kondisi terlalu panjang.');
            }
            $text=trim($text);
            if ($broken+$lost>0 && $item['allocation_role']==='primary' && $item['product_type']==='package' && $item['stock_mode']==='components') {
                throw new InvalidArgumentException('Kondisi paket komponen harus dicatat pada setiap komponen fisik.');
            }
            if ($broken+$lost>0 && (function_exists('mb_strlen')?mb_strlen($text,'UTF-8'):strlen($text))<5) {
                throw new InvalidArgumentException('Jelaskan alat rusak/hilang minimal 5 karakter.');
            }
            $result[$id]=['damaged'=>$broken,'missing'=>$lost,'note'=>$text];
        }
        return $result;
    }
    // Dipertahankan agar pemanggil lama tetap dapat melakukan validasi kerusakan saja.
    public static function validateDamage(array $allocations, array $damage, array $notes): array
    {
        return self::validateCondition($allocations, $damage, [], $notes);
    }
    public static function appointmentUTC(string $dueDate, string $time): string
    {
        if (!preg_match('/^17:(?:0[1-9]|[1-5][0-9])$|^18:00$/D',$time)) {
            throw new InvalidArgumentException('Janji khusus hanya pukul 17.01–18.00 WIB.');
        }
        $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $dueDate.' '.$time, new DateTimeZone('Asia/Jakarta'));
        if (!$local || $local->format('Y-m-d H:i')!==$dueDate.' '.$time) throw new InvalidArgumentException('Tanggal atau waktu janji tidak valid.');
        return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}

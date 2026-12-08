<?php
declare(strict_types=1);
namespace App\Services;
use DateTimeImmutable;
use InvalidArgumentException;
final class RentalDates {
    public static function validate(string $start, string $end, ?DateTimeImmutable $today = null): array {
        $today = ($today ?? new DateTimeImmutable('today'))->setTime(0,0);
        $a = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $b = DateTimeImmutable::createFromFormat('!Y-m-d', $end);
        if (!$a || !$b || $a->format('Y-m-d') !== $start || $b->format('Y-m-d') !== $end) { throw new InvalidArgumentException('Isi tanggal mulai dan selesai yang valid.'); }
        if ($a < $today || $a > $today->modify('+365 days')) { throw new InvalidArgumentException('Tanggal mulai harus antara hari ini dan 365 hari ke depan.'); }
        if ($b < $a) { throw new InvalidArgumentException('Tanggal selesai tidak boleh mendahului tanggal mulai.'); }
        $days = (int)$a->diff($b)->days + 1;
        if ($days > 30) { throw new InvalidArgumentException('Durasi maksimal 30 hari, termasuk tanggal mulai dan selesai.'); }
        return ['start'=>$start, 'end'=>$end, 'days'=>$days];
    }
}

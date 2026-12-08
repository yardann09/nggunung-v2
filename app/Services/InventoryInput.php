<?php
declare(strict_types=1);
namespace App\Services;

use InvalidArgumentException;

/** Validasi input inventaris berdiri sendiri: uji unit tanpa database. */
final class InventoryInput
{
    public static function id(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) { return null; }
        $str = (string)$value;
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', $str)) { return null; }
        $id = filter_var($str, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id === false ? null : $id;
    }
    public static function text(mixed $value, int $max, bool $required = true): string
    {
        if (!is_string($value)) { throw new InvalidArgumentException('Isi formulir tidak valid.'); }
        $value = trim($value);
        $len = function_exists('mb_strlen') ? mb_strlen($value,'UTF-8') : strlen($value);
        if (($required && $len === 0) || $len > $max) { throw new InvalidArgumentException("Teks wajib diisi dan tidak boleh melebihi {$max} karakter."); }
        return $value;
    }
    public static function unsigned(mixed $value, int $max, string $field): int
    {
        if (!is_string($value) && !is_int($value)) { throw new InvalidArgumentException("{$field} harus bilangan bulat."); }
        $raw = (string)$value;
        if (!preg_match('/^(0|[1-9][0-9]*)$/D', $raw) || strlen($raw)>18) { throw new InvalidArgumentException("{$field} harus bilangan bulat nonnegatif."); }
        $num = (int)$raw;
        if ((string)$num !== $raw || $num > $max) { throw new InvalidArgumentException("{$field} melewati batas yang diperbolehkan."); }
        return $num;
    }
    public static function slug(string $name): string
    {
        $s = strtolower(trim($name));
        if (function_exists('iconv')) { $tmp=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s); if (is_string($tmp)) {$s=$tmp;} }
        $s = trim((string)preg_replace('/[^a-z0-9]+/','-',$s), '-');
        if ($s==='') { throw new InvalidArgumentException('Nama memerlukan karakter huruf atau angka yang bisa digunakan sebagai slug.'); }
        return substr($s,0,110);
    }
    public static function components(mixed $ids, mixed $units): array
    {
        if (!is_array($ids) || !is_array($units) || count($ids)!==count($units) || count($ids)>12) {
            throw new InvalidArgumentException('Komponen paket tidak valid (maksimal 12).');
        }
        $items=[];
        foreach ($ids as $i=>$raw) {
            if ($raw==='' || $raw===null) { continue; }
            $id = self::id($raw);
            if ($id===null || isset($items[$id])) { throw new InvalidArgumentException('Komponen alat harus valid dan tidak boleh duplikat.'); }
            $qty=self::unsigned($units[$i]??'', 65535, 'Jumlah komponen');
            if ($qty < 1) { throw new InvalidArgumentException('Setiap komponen membutuhkan minimal satu unit.'); }
            $items[$id]=$qty;
        }
        return $items;
    }
}

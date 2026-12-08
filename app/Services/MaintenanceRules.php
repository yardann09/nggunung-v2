<?php
declare(strict_types=1);
namespace App\Services;
final class MaintenanceRules {
 public static function id(mixed $raw):int { $id=AccountRules::id($raw);if($id===null)throw new \InvalidArgumentException('ID tidak valid.');return $id; }
 public static function note(mixed $raw,int $min=10,int $max=1000):string {if(!is_string($raw))throw new \InvalidArgumentException('Catatan tidak valid.');$s=trim($raw);if(preg_match('//u',$s)!==1)throw new \InvalidArgumentException('UTF-8 tidak valid.');$len=function_exists('mb_strlen')?mb_strlen($s,'UTF-8'):preg_match_all('/./us',$s);if($len<$min||$len>$max)throw new \InvalidArgumentException("Catatan harus {$min}–{$max} karakter.");return $s;}
}

<?php
declare(strict_types=1);
namespace App\Services;
use InvalidArgumentException;
final class AccountRules
{
    private static function chars(string $text): int
    {
        if (preg_match('//u',$text)!==1) throw new InvalidArgumentException('Teks harus berupa UTF-8 yang valid.');
        return function_exists('mb_strlen') ? mb_strlen($text,'UTF-8') : (int)preg_match_all('/./us',$text);
    }
    public static function newStaff(array $input): array
    {
        $name=trim(is_string($input['name']??null)?$input['name']:'');
        $email=strtolower(trim(is_string($input['email']??null)?$input['email']:''));
        $phone=trim(is_string($input['phone']??null)?$input['phone']:'');
        $password=$input['password']??null;
        if(self::chars($name)<2||self::chars($name)>120)throw new InvalidArgumentException('Nama harus 2–120 karakter.');
        if(strlen($email)>191||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Email tidak valid.');
        if($phone!==''&&!preg_match('/^\+?[0-9\s().-]{8,25}$/D',$phone))throw new InvalidArgumentException('Nomor telepon tidak valid.');
        if(!is_string($password)||strlen($password)<12||strlen($password)>72)throw new InvalidArgumentException('Kata sandi awal minimal 12 dan maksimal 72 byte.');
        return ['name'=>$name,'email'=>$email,'phone'=>$phone===''?null:$phone,'password'=>$password];
    }
    public static function newRole(string $role): string
    {
        if(!in_array($role,['user','staff','admin'],true))throw new InvalidArgumentException('Role harus User, Staff, atau Admin.');
        return $role;
    }
    public static function id(mixed $raw): ?int
    {
        if(!is_int($raw)&&!is_string($raw))return null;
        $s=(string)$raw;
        if(!preg_match('/^[1-9][0-9]{0,17}$/D',$s))return null;
        $value=filter_var($s,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        return $value===false?null:$value;
    }
}

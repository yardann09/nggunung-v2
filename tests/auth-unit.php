<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (session_status()===PHP_SESSION_NONE) {session_start();}
use App\Services\Auth;
use App\Core\Csrf;
$tests=[];
$tests['Password hash dan verify'] = password_verify('kata-sandi-demo',password_hash('kata-sandi-demo',PASSWORD_DEFAULT));
$token=Csrf::token();
$_POST['_csrf']=$token;$tests['CSRF token valid'] = Csrf::validate();
$_POST['_csrf']='invalid';$tests['CSRF token salah ditolak'] = !Csrf::validate();
unset($_POST['_csrf']);$tests['CSRF token hilang ditolak'] = !Csrf::validate();
$tests['Redirect user kembali Beranda'] = Auth::routeAfterLogin('','user')==='beranda';
$tests['Redirect Staff ke Dashboard'] = Auth::routeAfterLogin('','staff')==='staff-dashboard';
$tests['Redirect Admin ke Dashboard'] = Auth::routeAfterLogin('','admin')==='admin-dashboard';
$tests['Redirect eksternal ditolak'] = Auth::routeAfterLogin('https://example.org','user')==='beranda';
$tests['Tidak boleh pindah ke dashboard role lain'] = Auth::routeAfterLogin('admin-dashboard','user')==='beranda';
$tests['Login dari halaman Beranda aman'] = Auth::routeAfterLogin('beranda','user')==='beranda';
$tests['Login dari profil tetap ke profil'] = Auth::routeAfterLogin('profil','user')==='profil';
$failed=0;foreach($tests as $name=>$ok){echo ($ok?'PASS: ':'FAIL: ').$name."\n";if(!$ok)$failed++;}
echo (count($tests)-$failed).'/'.count($tests)." unit test lulus.\n";exit($failed?1:0);

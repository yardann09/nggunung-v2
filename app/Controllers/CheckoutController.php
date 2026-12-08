<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Models\BookingWriter;
use App\Models\Catalog;
use App\Services\Auth;
use App\Services\BookingRules;
use InvalidArgumentException;
use Throwable;

final class CheckoutController
{
    private static function redirect(string $route, array $params = []): never
    {
        header('Location: '.url($route, $params), true, 303);
        exit;
    }

    private static function user(): ?array
    {
        $user = Auth::user();
        if (!$user) return null;
        if ($user['role'] !== 'user') {
            View::render('error', ['title'=>'Akses penyewaan khusus User', 'message'=>'Gunakan akun penyewa untuk membuat reservasi.'], 403);
            exit;
        }
        return $user;
    }

    public function show(): void
    {
        $given = query('product_id') !== '' || query('start') !== '' || query('end') !== '' || query('qty') !== '';
        if ($given) {
            try {
                $intent = BookingRules::intent(['product_id'=>query('product_id'),'start'=>query('start'),'end'=>query('end'),'qty'=>query('qty')]);
                $_SESSION['checkout_intent'] = $intent;
            } catch (InvalidArgumentException $e) {
                View::render('error', ['title'=>'Rencana sewa perlu diperbaiki', 'message'=>$e->getMessage()], 422);
                return;
            }
        }
        $intent = $_SESSION['checkout_intent'] ?? null;
        if (!is_array($intent)) { self::redirect('katalog'); }
        $user = self::user();
        if ($user === null) { self::redirect('login',['next'=>'checkout']); }
        try {
            $intent = BookingRules::intent($intent);
            $preview = self::preview($intent);
            $form = [
                'contact_name'=>(string)$user['name'], 'email'=>(string)$user['email'],
                'phone'=>(string)($user['phone'] ?? ''),
            ];
            View::render('checkout', ['title'=>'Konfirmasi reservasi','page'=>'checkout',
                'user'=>$user,'intent'=>$intent,'preview'=>$preview,'form'=>$form,'error'=>'']);
        } catch (InvalidArgumentException $e) {
            View::render('error', ['title'=>'Rencana sewa tidak tersedia','message'=>$e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('Checkout preview: '.$e::class.': '.$e->getMessage());
            View::render('error', ['title'=>'Checkout belum dapat dimuat','message'=>'Periksa koneksi database dan coba lagi.'], 503);
        }
    }

    public function create(): void
    {
        Csrf::requireValid();
        $user = self::user();
        if (!$user) { self::redirect('login',['next'=>'checkout']); }
        $intent = $_SESSION['checkout_intent'] ?? null;
        if (!is_array($intent)) { self::redirect('katalog'); }
        $contact = [
            'contact_name'=>$_POST['contact_name'] ?? null,
            'email'=>$_POST['email'] ?? null,
            'phone'=>$_POST['phone'] ?? null,
        ];
        try {
            $booking = BookingWriter::create((int)$user['id'],$intent,$contact);
            unset($_SESSION['checkout_intent']);
            self::redirect('pesanan', ['id'=>$booking['id']]);
        } catch (InvalidArgumentException $e) {
            $message = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Checkout create: '.$e::class.': '.$e->getMessage());
            $message = 'Reservasi belum dapat disimpan. Tidak ada pembayaran yang diproses. Coba lagi.';
        }
        try {
            $intent = BookingRules::intent($intent);
            $preview = self::preview($intent);
            View::render('checkout', ['title'=>'Periksa reservasi','page'=>'checkout',
                'user'=>$user,'intent'=>$intent,'preview'=>$preview,
                'form'=>[
                    'contact_name'=>is_string($contact['contact_name'])?$contact['contact_name']:'',
                    'email'=>is_string($contact['email'])?$contact['email']:'',
                    'phone'=>is_string($contact['phone'])?$contact['phone']:'',
                ],'error'=>$message], 422);
        } catch (Throwable $e) {
            error_log('Checkout error preview: '.$e::class.': '.$e->getMessage());
            View::render('error',['title'=>'Reservasi belum berhasil', 'message'=>$message.' Kembali ke katalog untuk mengecek stok.'],422);
        }
    }

    public function receipt(): void
    {
        $user = self::user();
        if (!$user) { self::redirect('login'); }
        $id = query('id');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D',$id)) {
            View::render('error',['title'=>'Pesanan tidak ditemukan','message'=>'Periksa tautan pesanan.'],404);
            return;
        }
        try {
            \App\Models\BookingLifecycle::expireOne((int)$id,(int)$user['id']);
            $booking=BookingWriter::ownedBooking((int)$id,(int)$user['id']);
            if (!$booking) {
                View::render('error',['title'=>'Pesanan tidak ditemukan','message'=>'Pesanan tidak tersedia untuk akun ini.'],404);
                return;
            }
            $incidents=\App\Models\BookingIncident::forBooking((int)$booking['id']);
            View::render('booking-receipt',['title'=>'Detail reservasi','page'=>'receipt','booking'=>$booking,'user'=>$user,'incidents'=>$incidents]);
        } catch (Throwable $e) {
            error_log('Booking receipt: '.$e::class.': '.$e->getMessage());
            View::render('error',['title'=>'Pesanan belum dapat dimuat','message'=>'Coba lagi setelah koneksi database tersedia.'],503);
        }
    }

    private static function preview(array $intent): array
    {
        $dates=['start'=>$intent['start'],'end'=>$intent['end'],'days'=>$intent['days']];
        $catalog=Catalog::read($dates);
        $product=null;
        foreach ($catalog['products'] as $item) {
            if ((int)$item['id'] === $intent['product_id']) { $product=$item; break; }
        }
        if (!$product) throw new InvalidArgumentException('Perlengkapan tidak tersedia. Kembali ke katalog.');
        return [
            'product'=>$product,
            'stock'=>(int)($catalog['available'][(string)$intent['product_id']] ?? 0),
            'total'=>BookingRules::amount((int)$product['daily_price'],$intent['qty'],$intent['days']),
        ];
    }
}

<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Models\BookingPayment;
use App\Services\Auth;
use Throwable;

/** Semua perubahan pembayaran dilakukan melalui POST + CSRF + ownership. */
final class PaymentController
{
    public function simulate(): void
    {
        Csrf::requireValid();
        $user = Auth::user();
        if (!$user) {
            header('Location: '.url('login'), true, 303);
            return;
        }
        if ($user['role'] !== 'user') {
            View::render('error', [
                'title' => 'Akses khusus penyewa',
                'message' => 'Simulasi pembayaran hanya tersedia untuk akun User.'
            ], 403);
            return;
        }
        $raw = $_POST['booking_id'] ?? null;
        if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,17}$/D', $raw)) {
            View::render('error', ['title' => 'Pesanan tidak ditemukan', 'message' => 'Periksa data pesanan.'], 404);
            return;
        }
        $id = (int)$raw;
        if ($id < 1) {
            View::render('error', ['title' => 'Pesanan tidak ditemukan', 'message' => 'Periksa data pesanan.'], 404);
            return;
        }
        try {
            $result = BookingPayment::simulate($id, (int)$user['id']);
            if ($result === 'not_found') {
                View::render('error', ['title' => 'Pesanan tidak ditemukan', 'message' => 'Pesanan tidak tersedia untuk akun ini.'], 404);
                return;
            }
            // Hasil ditentukan ulang dari DB di GET receipt, bukan dari query string.
            header('Location: '.url('pesanan', ['id' => $id]), true, 303);
        } catch (Throwable $e) {
            error_log('Payment simulate: '.$e::class.': '.$e->getMessage());
            View::render('error', ['title'=>'Simulasi belum berhasil',
                'message'=>'Status pesanan belum bisa dipastikan. Buka kembali detail pesanan sebelum mencoba lagi.'],503);
        }
    }
}

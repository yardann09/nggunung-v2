<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Models\BookingReader;
use App\Services\Auth;
use App\Services\BookingLookup;
use App\Services\BookingDisplay;
use Throwable;

final class BookingHistoryController
{
    private static function errorPage(int $status = 404): void
    {
        View::render('error', [
            'title' => 'Informasi booking tidak tersedia',
            'message' => 'Periksa kembali akses atau lakukan verifikasi kode dan kontak.'
        ], $status);
    }

    public function history(): void
    {
        $user = Auth::user();
        if (!$user) {
            header('Location: '.url('login',['next'=>'riwayat-sewa']), true, 303);
            return;
        }
        if ($user['role'] !== 'user') {
            View::render('error', ['title'=>'Akses khusus penyewa',
                'message'=>'Riwayat sewa hanya dapat dibuka oleh akun User.'], 403);
            return;
        }
        $raw = query('page');
        $page = (preg_match('/^[1-9][0-9]{0,3}$/D', $raw)) ? (int)$raw : 1;
        $selectedStatus = query('status');
        $allowedStatus = ['pending','confirmed','cancellation_pending','ongoing','completed','cancelled'];
        if (!in_array($selectedStatus, $allowedStatus, true)) $selectedStatus = '';
        try {
            $data = BookingReader::forUser((int)$user['id'], $page, 10, $selectedStatus);
            View::render('booking-history', [
                'title' => 'Riwayat Sewa', 'page' => 'booking-history', 'user' => $user,
                'rows' => $data['rows'], 'total' => $data['total'],
                'currentPage' => $data['page'], 'pages' => $data['pages'], 'selectedStatus' => $selectedStatus,
                'incidentSummaries' => \App\Models\BookingIncident::summaries(array_column($data['rows'], 'id')),
            ], 200, 'user');
        } catch (Throwable $e) {
            error_log('Booking history: '.$e::class.': '.$e->getMessage());
            View::render('error', ['title'=>'Riwayat belum dapat dimuat',
                'message'=>'Ada kendala membaca transaksi. Coba muat ulang halaman.'], 503);
        }
    }

    public function lookupForm(): void
    {
        View::render('booking-lookup', [
            'title'=>'Cek Booking','page'=>'booking-lookup','error'=>'', 'code'=>''
        ]);
    }

    public function lookupSubmit(): void
    {
        Csrf::requireValid();
        // A failed re-check must not keep a previous access grant alive.
        unset($_SESSION['booking_lookup_grant']);
        $rawCode = $_POST['booking_code'] ?? null;
        $rawCredential = $_POST['contact'] ?? null;
        $code = BookingLookup::code($rawCode);
        $credential = BookingLookup::credential($rawCredential);
        $now = time();
        $attempts = $_SESSION['booking_lookup_attempts'] ?? [];
        $rate = BookingLookup::allowAttempt(is_array($attempts) ? $attempts : [], $now);
        $_SESSION['booking_lookup_attempts'] = $rate['recent'];
        if (!$rate['allowed']) {
            View::render('booking-lookup', ['title'=>'Cek Booking','page'=>'booking-lookup',
                'error'=>'Terlalu banyak percobaan. Coba lagi dalam 10 menit.',
                'code'=>is_string($rawCode) ? substr(trim($rawCode), 0, 24) : ''],429);
            return;
        }
        try {
            $id = ($code && $credential) ? BookingReader::findVerified($code, $credential) : null;
            if ($id !== null) {
                unset($_SESSION['booking_lookup_attempts']);
                $_SESSION['booking_lookup_grant'] = ['id'=>$id, 'until'=>$now + 600];
                header('Location: '.url('status-booking'), true, 303);
                return;
            }
        } catch (Throwable $e) {
            error_log('Booking lookup failure: '.$e::class);
            View::render('error', ['title'=>'Pemeriksaan belum tersedia',
                'message'=>'Coba lagi ketika koneksi database tersedia.'],503);
            return;
        }
        $_SESSION['booking_lookup_attempts'][] = $now;
        View::render('booking-lookup', ['title'=>'Cek Booking','page'=>'booking-lookup',
            'error'=>'Kode booking atau kontak tidak cocok. Periksa kembali data yang dimasukkan.',
            'code'=>is_string($rawCode) ? substr(trim($rawCode),0,24) : ''],422);
    }

    public function status(): void
    {
        $grant = $_SESSION['booking_lookup_grant'] ?? null;
        $id = is_array($grant) ? ($grant['id'] ?? null) : null;
        if (!is_int($id) || !BookingLookup::verifiedSession($grant, $id, time())) {
            unset($_SESSION['booking_lookup_grant']);
            self::errorPage(403);
            return;
        }
        try {
            $booking = BookingReader::byId($id);
            if (!$booking) { self::errorPage(); return; }
            View::render('booking-status', ['title'=>'Status Booking','page'=>'booking-status',
                'booking'=>$booking,'incidents'=>\App\Models\BookingIncident::forBooking($id)]);
        } catch (Throwable $e) {
            error_log('Booking status failure: '.$e::class);
            View::render('error', ['title'=>'Status belum dapat dimuat',
                'message'=>'Coba lagi ketika koneksi database tersedia.'],503);
        }
    }

    public function pickup(): void
    {
        $raw = query('id');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', $raw)) { self::errorPage(); return; }
        $id = (int)$raw;
        if ($id < 1) { self::errorPage(); return; }
        try {
            $user = Auth::user();
            $owner = is_array($user) && $user['role'] === 'user' &&
                (int)($user['id'] ?? 0) > 0;
            $grant = $_SESSION['booking_lookup_grant'] ?? null;
            $verified = BookingLookup::verifiedSession(is_array($grant)?$grant:null, $id, time());
            if (!$owner && !$verified) { self::errorPage(403); return; }
            $booking = BookingReader::byId($id);
            if (!$booking || (!$verified && (!$owner || (int)$booking['user_id'] !== (int)$user['id']))) {
                self::errorPage(); return;
            }
            if (!BookingDisplay::pickupAllowed($booking)) { self::errorPage(403); return; }
            View::render('pickup-card', ['title'=>'Kartu Pengambilan', 'page'=>'pickup-card',
                'booking'=>$booking, 'user'=>$user]);
        } catch (Throwable $e) {
            error_log('Pickup card failure: '.$e::class);
            View::render('error', ['title'=>'Kartu belum dapat dimuat',
                'message'=>'Coba lagi ketika koneksi database tersedia.'],503);
        }
    }
}

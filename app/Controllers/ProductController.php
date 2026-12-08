<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\Catalog;
use App\Services\RentalDates;
use InvalidArgumentException;
use Throwable;

final class ProductController
{
    public function show(): void
    {
        $rawId = query('id');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', $rawId)) {
            View::render('error', ['title'=>'Perlengkapan tidak ditemukan', 'message'=>'Periksa pilihan perlengkapan dari katalog.'], 404);
            return;
        }
        $start = query('start');
        $end = query('end');
        $filterContext = [];
        foreach (['q','kind','category','sort','stock'] as $key) {
            $value = query($key);
            if ($value !== '') { $filterContext[$key] = substr($value, 0, 160); }
        }
        $dates = null;
        $error = '';
        if ($start !== '' || $end !== '') {
            try {
                $dates = RentalDates::validate($start, $end);
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }
        try {
            $data = Catalog::read($dates);
        } catch (Throwable $e) {
            error_log('Nggunung product detail error: '.$e::class);
            View::render('error', ['title'=>'Detail belum dapat dimuat', 'message'=>'Periksa koneksi dan coba lagi.'], 503);
            return;
        }
        $product = null;
        foreach ($data['products'] as $item) {
            if ((string)$item['id'] === $rawId) { $product = $item; break; }
        }
        if ($product === null) {
            View::render('error', ['title'=>'Perlengkapan tidak ditemukan', 'message'=>'Produk mungkin tidak lagi aktif. Silakan kembali ke katalog.'], 404);
            return;
        }
        $qtyRaw = query('qty');
        $qty = 1;
        if ($qtyRaw !== '') {
            if (!preg_match('/^(?:[1-9]|10)$/D', $qtyRaw)) {
                $error = $error ?: 'Jumlah sewa harus 1–10 unit.';
            } else {
                $qty = (int)$qtyRaw;
            }
        }
        $stock = $dates !== null ? (int)($data['available'][$rawId] ?? 0) : null;
        $canRent = $dates !== null && $error === '' && $stock !== null && $stock >= $qty;
        $total = null;
        if ($dates !== null && $error === '') {
            $price = (int)$product['daily_price'];
            $unitsAndDays = $qty * (int)$dates['days'];
            if ($unitsAndDays > 0 && $price >= 0 && $price <= intdiv(PHP_INT_MAX, $unitsAndDays)) {
                $total = $price * $unitsAndDays;
            } else {
                $error = 'Estimasi biaya tidak dapat dihitung. Hubungi petugas.';
                $canRent = false;
            }
        }
        $packageContents = [];
        if (($product['product_type'] ?? '') === 'package') {
            $packageContents = Catalog::packageContents((int)$product['id']);
        }
        View::render('product-detail', [
            'title' => $product['name'], 'page'=>'product-detail', 'product'=>$product,
            'start'=>$start, 'end'=>$end, 'dates'=>$dates, 'qty'=>$qty,
            'stock'=>$stock, 'total'=>$total, 'canRent'=>$canRent,
            'error'=>$error, 'filterContext'=>$filterContext, 'media'=>$data['media'] ?? [], 'packageContents'=>$packageContents,
        ], $error ? 422 : 200);
    }
}

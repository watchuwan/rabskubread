<?php

namespace App\Services;

/**
 * Kesalahan checkout yang pesannya aman ditampilkan ke pelanggan.
 * Dilempar di dalam transaksi untuk membatalkan (rollback) pembuatan pesanan.
 */
class CheckoutException extends \RuntimeException
{
}

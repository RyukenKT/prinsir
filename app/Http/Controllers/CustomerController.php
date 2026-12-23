<?php

namespace App\Http\Controllers;

use App\Support\Bacaan;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function katalog()
    {
        return view('customer.katalog', ['katalog' => Bacaan::katalog()]);
    }

    public function buat(string $product)
    {
        $produk = Bacaan::produk()->where('isAvailable', true)->firstWhere('productId', $product) ?? abort(404);

        return view('customer.form-pesanan', ['produk' => $produk]);
    }

    public function daftar(Request $request)
    {
        $semua = Bacaan::pesananCustomer($request->user()->userId);
        $filter = $request->query('filter');

        return view('customer.pesanan', [
            'adaPesanan' => $semua->isNotEmpty(),
            'filter' => $filter,
            'jumlah' => $semua->countBy(fn ($o) => $o['orderStatus']->kelompokCustomer()),
            'pesanan' => $semua->when($filter, fn ($c) => $c->filter(fn ($o) => $o['orderStatus']->kelompokCustomer() === $filter)),
        ]);
    }

    public function detail(Request $request, string $order)
    {
        $pesanan = Bacaan::untukCustomer(Bacaan::query()->where('customerId', $request->user()->userId)->findOrFail($order));

        return view('customer.detail', ['o' => $pesanan, 'toko' => Bacaan::toko()]);
    }

    public function chat(Request $request)
    {
        $pesanan = Bacaan::pesananCustomer($request->user()->userId);

        return view('customer.chat', ['pesanan' => $pesanan, 'dipilih' => $pesanan->firstWhere('orderId', $request->query('order'))]);
    }

    public function notifikasi(Request $request)
    {
        return view('customer.notifikasi', ['notifikasi' => Bacaan::notifikasi($request->user())]);
    }
}

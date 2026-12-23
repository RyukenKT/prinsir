<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\User;
use App\Rules\IsiBerkas;
use App\Support\Bacaan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Pengelolaan katalog, akun staf, dan pengaturan toko. Hanya Admin. */
class TokoController extends Controller
{
    public function produk(Request $r): JsonResponse
    {
        $produk = $r->filled('productId') ? Product::findOrFail($r->string('productId')) : null;
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('products', 'name')->ignore($produk?->productId, 'productId')],
            'satuan' => [Rule::requiredIf(! $produk), 'in:per lembar,per m²'], 'description' => 'nullable|string|max:500',
            'basePrice' => 'required|integer|between:0,999999999', 'designFee' => 'nullable|integer|between:0,999999999',
            'image' => ['nullable', 'file', 'max:5120', new IsiBerkas('png', 'jpg')],
            'options' => 'nullable|array', 'options.*' => 'array|max:50',
            'options.*.*.label' => 'required|string|max:150', 'options.*.*.extraPrice' => 'required|integer|between:0,999999999',
        ]);

        DB::transaction(function () use ($r, $d, $produk) {
            $isi = ['name' => $d['name'], 'description' => $d['description'] ?? null, 'basePrice' => $d['basePrice'], 'designFee' => $d['designFee'] ?? null, 'isAvailable' => $r->boolean('isAvailable'), 'needsCustomQuote' => $r->boolean('needsCustomQuote')];
            if ($r->hasFile('image')) {
                $isi['imageURL'] = '/storage/'.$r->file('image')->storeAs('produk', Str::random(40).'.'.strtolower($r->file('image')->getClientOriginalExtension()), 'public');
            }
            $produk
                ? $produk->update($isi)
                : $produk = Product::create($isi + ['productId' => Str::slug($d['name']).'-'.Str::lower(Str::random(4)), 'category' => $d['name'], 'unit' => Str::after($d['satuan'], 'per '), 'createdAt' => now()]);

            // Opsi yang dihapus dinonaktifkan. Pesanan lama menyimpan salinan pilihannya sendiri.
            ProductOption::where('productId', $produk->productId)->update(['isActive' => false]);
            foreach ($d['options'] ?? [] as $grup => $daftar) {
                throw_if(mb_strlen($grup) > 80, ValidationException::withMessages(['options' => 'Nama kelompok opsi terlalu panjang.']));
                foreach ($daftar as $o) {
                    ProductOption::updateOrCreate(['productId' => $produk->productId, 'optionGroup' => $grup, 'label' => $o['label']], ['extraPrice' => $o['extraPrice'], 'isActive' => true]);
                }
            }
        });

        return response()->json(['redirect' => '/admin/katalog-tarif']);
    }

    public function pengguna(Request $r): JsonResponse
    {
        // Akun Customer hanya bisa dilihat (AUT-04).
        $staf = $r->filled('userId') ? User::where('role', '<>', 'customer')->findOrFail($r->string('userId')) : null;
        $r->merge(['email' => mb_strtolower(trim((string) $r->input('email')))]);
        $d = $r->validate([
            'name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($staf?->userId, 'userId')],
            'password' => [Rule::requiredIf(! $staf), 'string', 'min:8', 'max:72'],
        ]);
        $isi = ['name' => $d['name'], 'email' => $d['email'], 'isActive' => $r->boolean('isActive')];

        if ($staf) {
            throw_if($staf->is($r->user()) && ! $isi['isActive'], ValidationException::withMessages(['isActive' => 'Kamu tidak bisa menonaktifkan akunmu sendiri.']));
            $staf->update($isi);
        } else {
            // Akun Admin hanya dibuat di database lewat php artisan printsir:admin (D7).
            User::create($isi + ['password' => $d['password'], 'role' => 'designer']);
        }

        return response()->json(['redirect' => '/admin/pengguna']);
    }

    public function pengaturan(Request $r): JsonResponse
    {
        $d = $r->validate([
            'rekening' => 'required|array:bank,nomor,nama', 'rekening.bank' => 'required|string|max:50', 'rekening.nomor' => ['required', 'string', 'max:30', 'regex:/^[0-9 -]+$/'], 'rekening.nama' => 'required|string|max:100',
            'kebijakan' => 'required|string|max:3000', 'templatPesan' => 'nullable|string|max:1000',
        ]);
        $toko = ['rekening' => $d['rekening'], 'kebijakan' => array_values(array_filter(array_map(trim(...), preg_split('/\R/', $d['kebijakan'])))), 'templatPesan' => $d['templatPesan'] ?? ''] + Bacaan::toko();
        DB::table('store_settings')->updateOrInsert(['settingKey' => 'toko'], ['settingValue' => json_encode($toko, JSON_UNESCAPED_UNICODE), 'updatedBy' => $r->user()->userId]);

        return response()->json(['redirect' => '/admin/pengaturan']);
    }
}

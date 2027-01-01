# Kontrak integrasi

Berlaku sejak backend terhubung pada 22 Desember 2026. Validasi ada di `PesananController`, `TokoController`, `ChatController`, dan `AuthController`. Semua perubahan status pesanan hanya lewat `app/Services/Pesanan.php`.

## Bentuk jawaban

| Keadaan | Jawaban |
|---|---|
| Berhasil | 200 `{"redirect": "/pesanan/ps-…"}`. Tanpa `redirect`, halaman dimuat ulang. |
| Validasi gagal | 422 `{"message": "…", "errors": {"field": ["…"]}}` |
| Belum login / salah peran / bukan pemilik | 401 / 403 / 404 |
| Sudah berubah (aksi ganda, versi usang) | 409 `{"message": "…"}` |
| Sesi habis / file terlalu besar | 419 / 413, pesan disediakan frontend |

Semua POST membawa `X-CSRF-TOKEN` dan `Accept: application/json`. `{order}` adalah kode pesanan huruf kecil, misalnya `ps-261204-003`. Harga, status, kuota, dan pemilik selalu ditentukan server.

## Umum

| Route | Field |
|---|---|
| `login.kirim` POST /masuk (form biasa) | email, password. Lima kali salah per email dan alamat IP dikunci satu menit. |
| `daftar.kirim` POST /daftar | name, email, phone (tanpa +62), password min 8. Peran selalu customer (U02). |
| `notifikasi.buka` GET /notifikasi/{id} | Menandai terbaca, lalu membuka pesanan terkait. |
| `berkas` GET /berkas/{jenis}/{id} | Tautan bertanda tangan, berlaku 30–60 menit. Sesi dan hak akses tetap diperiksa. jenis: desain, referensi, bukti, preview, master, lampiran. |

## Customer (pemilik pesanan)

| Route | Field | Hasil |
|---|---|---|
| `pesanan.simpan` POST /pesanan | productId, specs[nama], quantity, notes, designService; `file` bila desain sendiri; `brief[description]`, `brief[ukuran]`, `reference` bila dibantu | `new`. Harga dihitung ulang di server. |
| `pesanan.file` /pesanan/{order}/file | file (PDF, CDR, AI, PSD, PNG, JPG, maks 50 MB) | `new` |
| `pesanan.batal` …/batal | reason (opsional) | Hanya sebelum dibayar (`Order::BISA_BATAL`), selain itu 409. Admin mendapat notifikasi. |
| `pesanan.harga` …/harga | decision: accepted atau rejected, decisionNote | Tolak hanya untuk penawaran khusus (U20) |
| `pesanan.pembayaran` …/pembayaran | proof (JPG, PNG, PDF), policyAccepted=1 | `payment_verification`. Bukti lama tetap disimpan. |
| `pesanan.desain` …/desain | reviewAction: approved atau revision, versionNumber, comments (wajib untuk revision) | Revisi ditolak saat kuota 0 (U11, U21) |

## Admin (`admin.aksi.*`, awalan /admin/aksi)

| Route | Field |
|---|---|
| `review` /pesanan/{order}/review | decision: passed atau needs_reupload; notes (wajib untuk needs_reupload); kind=custom, printCost, designCost untuk penawaran khusus |
| `pembayaran` | decision: verified (amount, harus sama dengan tagihan) atau rejected (notes wajib) |
| `estimasi-jadi` | estimatedCompletion (Y-m-d, paling awal hari ini). Setelah dibayar sampai Diproduksi (`Order::DIKERJAKAN`), untuk kedua layanan. Customer mendapat notifikasi bila tanggalnya berubah. |
| `batal` | reason (wajib, kecuali batas bayar sudah lewat). Hanya sebelum dibayar (`Order::BISA_BATAL`), selain itu 409. |
| `penugasan` | designerId, instructions. Bisa dikirim lagi selama Desain Dikerjakan untuk mengalihkan tugas. |
| `desain` | decision: passed atau returned, versionNumber, notes (wajib untuk returned) |
| `produksi` | orderStatus: in_production, ready_for_pickup, atau completed (hanya satu langkah maju) |
| `produk` /produk | productId (kosong untuk produk baru), satuan (hanya produk baru), name, description, image (PNG, JPG, maks 5 MB), basePrice, designFee, isAvailable, needsCustomQuote, options[grup][i][label, extraPrice] |
| `pengguna` /pengguna | userId (kosong untuk akun baru), name, email, password (hanya akun baru), isActive. Akun baru selalu Designer. |
| `pengaturan` /pengaturan | rekening[bank, nomor, nama], kebijakan, templatPesan |

## Designer (`designer.aksi.*`, hanya tugas yang ditugaskan kepadanya)

| Route | Field |
|---|---|
| `estimasi` /designer/aksi/tugas/{order}/estimasi | designEta (Y-m-d) |
| `versi` …/versi | preview (PNG, JPG), master (CDR, AI, PDF), notes. Tiap file maks 50 MB, preview maks 4000 × 4000 piksel. Ditolak bila estimasi kosong (U10). |

Jangan kirim pembayaran, harga, atau kontak customer ke halaman Designer.

## Live Chat

Satu thread per customer. Customer memakai `chat.pesan`, `chat.kirim`, `chat.baca`. Admin memakai `admin.aksi.chat.*` dengan `{customer}`.

- **GET** pesan: `{"data": [Pesan], "adaSebelumnya": false}`, 50 pesan per halaman, dimuat ulang tiap 10 detik. `?sebelum={messageId}` untuk halaman lama.
- **POST** kirim: messageId (UUID dari browser), message, orderId (opsional), attachment (opsional, PNG atau JPG, maks 10 MB). Jawaban `{"data": Pesan}`. messageId yang sama dengan isi yang sama mengembalikan pesan yang sudah ada, dengan isi berbeda dijawab 409.
- **POST** baca: messageId. Hanya pesan itu yang ditandai terbaca, untuk akun yang membaca.

```json
{"messageId": "uuid", "dariSaya": false, "pengirim": "Admin", "message": "Siap, Kak.",
 "order": {"orderId": "ps-261204-003", "orderCode": "PS-261204-003", "judul": "Stiker"},
 "attachmentURL": null, "sentAt": "2026-12-04T13:50:00+07:00", "dibaca": true}
```

Dari percakapan Customer, Designer hanya menerima pesan dengan `orderId` tugasnya, tanpa kotak balas (D3, U19).

### Chat Admin–Designer (D11)

Satu thread per penugasan (`chat_threads.assignmentId`), memakai bentuk data yang sama tanpa `orderId` di pesan. Route: `admin.aksi.chat-tugas.*` dan `designer.aksi.chat-tugas.*` dengan `{order}`. Customer dan Designer lain ditolak. Saat tugas dialihkan, Designer pengganti mendapat percakapan baru dan yang lama tidak bisa dibuka lagi. Tugas yang selesai atau pesanan yang batal hanya bisa dibaca.

## Data baca

Bentuk pesanan, produk, dan notifikasi dibuat di `app/Support/Bacaan.php`: `bentuk` untuk Admin, `untukCustomer`, dan `untukDesigner`. Data yang tidak boleh dilihat dibuang di sana, bukan disembunyikan di tampilan.

<?php

// Hanya aturan yang dipakai di app/. Aturan baru perlu ditambahkan di sini, kalau tidak kode mentahnya yang tampil.
return [
    'accepted' => ':Attribute harus disetujui.',
    'after_or_equal' => ':Attribute tidak boleh sebelum hari ini.',
    'array' => ':Attribute tidak valid.',
    'between' => ['numeric' => ':Attribute harus antara :min dan :max.'],
    'confirmed' => 'Ulangi :attribute dengan isi yang sama.',
    'date_format' => ':Attribute bukan tanggal yang valid.',
    'decimal' => ':Attribute maksimal 1 angka di belakang koma.',
    'dimensions' => 'Ukuran gambar maksimal 4000 × 4000 piksel.',
    'email' => 'Format email tidak valid.',
    'exists' => ':Attribute tidak ditemukan.',
    'file' => ':Attribute harus berupa file.',
    'in' => 'Pilihan :attribute tidak valid.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'max' => ['array' => ':Attribute maksimal :max pilihan.', 'file' => ':Attribute terlalu besar. Maksimal :max KB.', 'string' => ':Attribute maksimal :max karakter.'],
    'min' => ['numeric' => ':Attribute minimal :min.', 'string' => ':Attribute minimal :min karakter.'],
    'numeric' => ':Attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',
    'uploaded' => ':Attribute gagal diunggah. Periksa ukuran file, lalu coba lagi.',
    'uuid' => ':Attribute tidak valid.',

    'custom' => [
        'email' => ['unique' => 'Akun sudah tersedia'],
        'phone' => ['regex' => 'Nomor WhatsApp dimulai dengan 8, tanpa angka 0 di depan.'],
    ],

    'attributes' => [
        'amount' => 'nominal', 'attachment' => 'lampiran', 'basePrice' => 'harga dasar', 'brief.description' => 'brief', 'brief.ukuran' => 'ukuran',
        'comments' => 'catatan revisi', 'decision' => 'keputusan', 'decisionNote' => 'catatan', 'description' => 'deskripsi', 'designCost' => 'biaya jasa desain',
        'designEta' => 'estimasi selesai', 'designFee' => 'biaya jasa desain', 'designService' => 'jenis layanan', 'designerId' => 'designer', 'estimatedCompletion' => 'estimasi jadi', 'image' => 'foto',
        'instructions' => 'instruksi', 'kebijakan' => 'kebijakan', 'master' => 'file master', 'message' => 'pesan', 'name' => 'nama', 'notes' => 'catatan',
        'options.*.*.extraPrice' => 'harga tambahan', 'options.*.*.label' => 'nama opsi', 'phone' => 'nomor WhatsApp', 'policyAccepted' => 'kebijakan', 'printCost' => 'biaya cetak',
        'proof' => 'bukti transfer', 'quantity' => 'jumlah', 'reason' => 'alasan', 'reference' => 'file referensi',
        'rekening.bank' => 'nama bank', 'rekening.nama' => 'nama pemilik rekening', 'rekening.nomor' => 'nomor rekening', 'specs.lebar' => 'lebar', 'specs.panjang' => 'panjang',
        'templatPesan' => 'templat pesan',
    ],
];

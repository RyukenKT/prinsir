// Perkiraan harga untuk tampilan. Harga yang berlaku selalu dari server.
export function hitungEstimasi(produk, { opsi, jumlah, panjang, lebar, dibantu }) {
    const tambahan = Object.entries(produk.options).reduce((n, [grup, daftar]) => n + (daftar[opsi[grup]] ?? 0), 0);
    const luas = produk.perMeter ? Number(panjang) * Number(lebar) : 1;
    const cetak = Math.round((produk.basePrice + tambahan) * luas * Number(jumlah));
    const desain = dibantu ? (produk.designFee ?? 0) : 0;
    if (!Number.isFinite(cetak) || cetak <= 0) return null;
    return { cetak, desain, total: cetak + desain };
}

export function periksaFile(file, ekstensi, maksMB) {
    const akhiran = file.name.split('.').pop().toLowerCase();
    const izin = ekstensi.includes('jpg') ? [...ekstensi, 'jpeg'] : ekstensi;
    if (!file.name.includes('.') || !izin.includes(akhiran)) return 'Format file tidak didukung';
    if (maksMB && file.size > maksMB * 1024 * 1024) return `Ukuran file melebihi ${maksMB} MB`;
    return '';
}

// Gabungkan hasil server ke daftar lokal tanpa duplikat, urut sentAt lalu messageId.
export function gabungPesan(lama, baru) {
    const peta = new Map(lama.map((p) => [p.messageId, p]));
    baru.forEach((p) => peta.set(p.messageId, p));
    return [...peta.values()].sort((a, b) => new Date(a.sentAt) - new Date(b.sentAt) || a.messageId.localeCompare(b.messageId));
}

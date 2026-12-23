import assert from 'node:assert/strict';
import test from 'node:test';
import { gabungPesan, hitungEstimasi, periksaFile } from '../../resources/js/hitung.js';

const stiker = { productId: 'stiker', basePrice: 8000, designFee: 50000, options: { Ukuran: { A4: 0, 'A3+': 7000 }, Laminasi: { Tanpa: 0, Doff: 1000 } } };
const banner = { productId: 'banner', perMeter: true, basePrice: 25000, designFee: 50000, options: { Bahan: { 280: 0, 340: 5000 } } };

test('estimasi stiker dengan jasa desain', () => {
    assert.deepEqual(hitungEstimasi(stiker, { opsi: { Ukuran: 'A3+', Laminasi: 'Doff' }, jumlah: 10, dibantu: true }), { cetak: 160000, desain: 50000, total: 210000 });
});
test('banner dihitung per meter persegi', () => {
    assert.equal(hitungEstimasi(banner, { opsi: { Bahan: 340 }, jumlah: 2, panjang: 3, lebar: 1.5 }).total, 270000);
});
test('isian kosong tidak menghasilkan harga', () => {
    assert.equal(hitungEstimasi(stiker, { opsi: {}, jumlah: '' }), null);
    assert.equal(hitungEstimasi(banner, { opsi: {}, jumlah: 1, panjang: 'x', lebar: 1 }), null);
});
test('U07 dan U17: batas 50 MB dan format', () => {
    const mb = 1024 * 1024;
    assert.equal(periksaFile({ name: 'a.PSD', size: 50 * mb }, ['pdf', 'psd'], 50), '');
    assert.match(periksaFile({ name: 'a.psd', size: 50 * mb + 1 }, ['psd'], 50), /melebihi 50 MB/);
    assert.match(periksaFile({ name: 'a.psd', size: 1 }, ['cdr', 'ai', 'pdf'], 50), /Format/);
    assert.equal(periksaFile({ name: 'a.jpeg', size: 1 }, ['jpg']), '');
});
test('pesan digabung tanpa duplikat dan terurut', () => {
    const a = { messageId: 'b', sentAt: '2026-12-04T10:00:00+07:00' };
    const b = { messageId: 'a', sentAt: '2026-12-04T03:00:00Z' };
    assert.deepEqual(gabungPesan([a], [a, b]).map((p) => p.messageId), ['a', 'b']);
});

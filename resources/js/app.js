import { gabungPesan, hitungEstimasi, periksaFile } from './hitung';

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content ?? window.csrfPrintsir;
const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
const GAGAL_JARINGAN = 'Koneksi terputus. Periksa internet, lalu coba lagi.';

const pesanGalat = (status, isi) => isi?.message && status !== 419 && status < 500
    ? isi.message
    : { 413: 'File terlalu besar untuk diterima server.', 419: 'Sesi berakhir. Muat ulang halaman, lalu coba lagi.' }[status] ?? 'Terjadi kesalahan di server. Coba lagi.';

// XHR dipakai karena fetch tidak melaporkan progres unggah.
function kirimData(url, data, progres = () => {}) {
    return new Promise((selesai, tolak) => {
        const x = new XMLHttpRequest();
        x.open('POST', url);
        x.setRequestHeader('Accept', 'application/json');
        x.setRequestHeader('X-CSRF-TOKEN', csrf());
        x.upload.onprogress = (e) => e.lengthComputable && progres(Math.round((e.loaded / e.total) * 100));
        x.onerror = () => tolak({ message: GAGAL_JARINGAN });
        x.onload = () => {
            let isi = null;
            try { isi = JSON.parse(x.responseText); } catch { /* bukan JSON */ }
            x.status >= 200 && x.status < 300 && isi ? selesai(isi) : tolak({ message: pesanGalat(x.status, isi), errors: isi?.errors });
        };
        x.send(data);
    });
}

const formAksi = () => ({
    mengirim: false, progres: 0, pesan: '', galat: {},
    async kirim(e) {
        if (this.mengirim) return;
        const form = e.target;
        const data = new FormData(form, e.submitter);
        Object.assign(this, { mengirim: true, progres: 0, pesan: '', galat: {} });
        try {
            const hasil = await kirimData(form.action, data, (p) => (this.progres = p));
            window.location.assign(hasil.redirect ?? window.location.href);
        } catch (g) {
            this.pesan = g.message;
            this.galat = Object.fromEntries(Object.entries(g.errors ?? {}).map(([k, v]) => [k, v[0]]));
            this.mengirim = false;
        }
    },
});

document.addEventListener('alpine:init', () => {
    const { Alpine } = window;
    Alpine.magic('rupiah', () => rupiah);
    Alpine.data('formAksi', formAksi);
    Alpine.data('formBayar', () => ({ ...formAksi(), setuju: false, bukti: '' }));
    Alpine.data('tarif', (opsi) => ({ ...formAksi(), opsi }));

    Alpine.data('dropzone', (ekstensi, maksMB) => ({
        nama: '', ukuran: '', salah: '', seret: false,
        pilih() {
            const file = this.$refs.input.files[0];
            this.salah = file ? periksaFile(file, ekstensi, maksMB) : '';
            this.nama = file && !this.salah ? file.name : '';
            this.ukuran = file ? (file.size / 1048576).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MB' : '';
            if (this.salah) this.$refs.input.value = '';
            this.$dispatch('file-dipilih', { name: this.$refs.input.name, nama: this.nama });
        },
        jatuh(e) {
            this.seret = false;
            if (this.$refs.input.disabled || !e.dataTransfer.files.length) return;
            const satu = new DataTransfer();
            satu.items.add(e.dataTransfer.files[0]);
            this.$refs.input.files = satu.files;
            this.pilih();
        },
    }));

    Alpine.data('formPesanan', (produk, awal) => ({
        ...formAksi(), produk, langkah: 1, dibantu: false, brief: '', ukuranDesain: '', catatan: '', file: '', ...awal,
        get estimasi() { return hitungEstimasi(this.produk, this); },
        get ringkasan() {
            const ukuran = this.produk.perMeter ? [`${this.panjang} × ${this.lebar} m`] : [];
            return [this.produk.name, ...ukuran, ...Object.entries(this.opsi).map(([g, v]) => (v === 'Tanpa' ? `Tanpa ${g.toLowerCase()}` : v)), `${this.jumlah} ${this.produk.unit}`].join(' · ');
        },
        lanjut() {
            // Periksa hanya isian pada langkah yang sedang tampil.
            const salah = [...this.$root.querySelectorAll(`[data-langkah="${this.langkah}"] :is(input,textarea)`)].find((i) => !i.disabled && !i.checkValidity());
            if (salah) return salah.reportValidity();
            if (this.langkah === 2 && !this.dibantu && !this.file) { this.galat = { file: 'Unggah file desain dulu.' }; return; }
            this.ke(this.langkah + 1);
        },
        ke(n) {
            this.galat = {};
            this.langkah = n;
            this.$nextTick(() => { window.scrollTo({ top: 0 }); this.$refs.judul.focus({ preventScroll: true }); });
        },
    }));

    Alpine.data('chat', ({ urlPesan, urlKirim, urlBaca, order = null }) => ({
        pesan: [], memuat: true, galatMuat: '', teks: '', order, lampiran: null, adaSebelumnya: false, galatLampiran: '',
        init() {
            this.muat();
            // shortcut: polling 10 detik, ganti dengan Reverb/Echo bila jumlah percakapan aktif membebani server.
            const jeda = setInterval(() => document.hidden || this.muat(), 10000);
            const sambung = () => document.hidden || this.muat();
            window.addEventListener('online', sambung);
            document.addEventListener('visibilitychange', sambung);
            this.destroy = () => { clearInterval(jeda); window.removeEventListener('online', sambung); document.removeEventListener('visibilitychange', sambung); };
        },
        async muat(sebelum = null) {
            try {
                const url = new URL(urlPesan, location.origin);
                if (sebelum) url.searchParams.set('sebelum', sebelum);
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!r.ok) throw r;
                const isi = await r.json();
                const jumlahLama = this.pesan.length;
                const pertama = this.memuat;
                this.pesan = gabungPesan(this.pesan, isi.data);
                if (sebelum || pertama) this.adaSebelumnya = isi.adaSebelumnya;
                this.galatMuat = '';
                if (!sebelum && this.pesan.length > jumlahLama) this.keBawah();
            } catch {
                this.galatMuat = 'Pesan belum bisa dimuat. Mencoba lagi otomatis.';
            } finally { this.memuat = false; }
        },
        keBawah() { this.$nextTick(() => (this.$refs.daftar.scrollTop = this.$refs.daftar.scrollHeight)); },
        pilihLampiran(e) {
            const file = e.target.files[0] ?? null;
            this.galatLampiran = file ? periksaFile(file, ['png', 'jpg']) && 'Lampiran harus gambar PNG atau JPG.' : '';
            this.lampiran = this.galatLampiran ? null : file;
            e.target.value = '';
        },
        tulis() {
            const message = this.teks.trim();
            if (!message) return;
            const p = { messageId: crypto.randomUUID(), dariSaya: true, pengirim: 'Anda', message, order: this.order, lampiran: this.lampiran, sentAt: new Date().toISOString(), dibaca: true, keadaan: 'mengirim' };
            this.pesan.push(p);
            this.teks = ''; this.lampiran = null;
            this.keBawah();
            this.kirim(p.messageId);
        },
        // messageId tetap sama saat dicoba lagi agar server bisa mengenali pengulangan.
        async kirim(id) {
            const p = this.pesan.find((x) => x.messageId === id);
            p.keadaan = 'mengirim'; p.sebab = '';
            const data = new FormData();
            data.set('messageId', p.messageId);
            data.set('message', p.message);
            if (p.order) data.set('orderId', p.order.orderId);
            if (p.lampiran) data.set('attachment', p.lampiran);
            try {
                const hasil = await kirimData(urlKirim, data);
                this.pesan = gabungPesan(this.pesan, [hasil.data]);
            } catch (g) { p.keadaan = 'gagal'; p.sebab = g.message; }
        },
        terlihat(p) {
            if (p.dibaca) return;
            // Tab dibuka di latar belakang: tandai saat benar-benar dilihat.
            if (document.hidden) return document.addEventListener('visibilitychange', () => this.terlihat(p), { once: true });
            p.dibaca = true;
            const data = new FormData();
            data.set('messageId', p.messageId);
            kirimData(urlBaca, data).catch(() => {});
        },
        waktu(iso) { return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' }).format(new Date(iso)); },
        hari(iso) { return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(iso)); },
    }));
});

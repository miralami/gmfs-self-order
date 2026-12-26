# GMFS Pemesanan Mandiri: Rencana Induk Pengembangan dan Penelitian

> **Revisi:** v4, 11 Desember 2026. Menggantikan v3 (28 Okt 2026, versi React dan 3 prototipe; tetap ada di riwayat git).
> **Sumber kebenaran:** naskah proposal `TUGAS AKHIR/1_NASKAH/Metopen_Afif.docx` (final untuk sidang proposal, 18 Des 2026). Jika rencana ini bertentangan dengan naskah, naskah yang benar, lalu rencana ini diperbaiki. Keputusan di luar naskah ada di `TUGAS AKHIR/TA_MANAJEMEN-KERJA.md` bagian 3, dan status tugas ada di `TUGAS AKHIR/TA_KANBAN.md`.
> **Judul:** Rancang Bangun Sistem Pemesanan Mandiri Berbasis Web pada Gajah Mada Food Street Menggunakan Metode Prototyping (D-43, 16 Des 2026).
> **Metode:** kualitatif + *prototyping* (Pressman & Maxim, 2020), **2 iterasi**. Setiap iterasi terdiri atas *communication*, *quick plan*, *modeling quick design*, *construction of prototype*, serta pengujian dan umpan balik. Tidak ada tahap *deployment/delivery*.
> **Prinsip:** Bab III adalah janji (Deki, 26 Nov). Lantai janji wajib tercapai. Tambahan dicatat sebagai *deliver more* di `TUGAS AKHIR/TA_JANJI-MINIMAL_DELIVER-MORE.md` bagian B dan tidak dijanjikan di sini.

Lokasi berkas: path yang diawali `TUGAS AKHIR/` berarti `C:\Users\Sena\OneDrive - Telkom University\TUGAS AKHIR\`. Path lain relatif terhadap repo ini.

---

## 0. Cara memakai dokumen ini

- **Pembagian tempat.** Kode, bukti uji otomatis (`docs/EVIDENCE.md`), dan dokumen teknis tinggal di repo. Naskah, SRS, transkrip, log umpan balik, hasil UAT, dan semua data responden tinggal di folder TA. Repo ini ada di GitHub (`miralami/gmfs-self-order`), jadi data pribadi narasumber dan responden jangan pernah masuk repo.
- **ID tugas.** Setiap tugas punya ID (`P0-xx` persiapan, `I1-xx` iterasi 1, `I2-xx` iterasi 2, `R-xx` pelaporan). Pesan commit memuat ID ini (protokol log PPR-04, bagian 11).
- **ID dari folder TA** (C-, K-, P-, T-, PPR-) dipakai apa adanya agar bisa dilacak ke Kanban.
- **Naskah tidak menyebut AI** (keputusan 21 Nov dan 4 Des), tetapi template prodi mewajibkan Lampiran Pendukung AI, sehingga hal ini masih terbuka sebagai P-01 (bagian 3). Sampai P-01 diputuskan, log prompt hanya dipakai untuk *paper* (bagian 11) dan tidak ditulis ke Bab IV sampai VI.

---

## 1. Janji naskah yang harus dipenuhi (ringkas)

**RM1/T1, rancang bangun.** Sistem pemesanan mandiri berbasis web di GMFS dengan empat kemampuan:
- pemesanan lintas gerai dalam satu keranjang dan satu kali pembayaran;
- penerusan pesanan beserta nomor meja ke setiap gerai **setelah** pembayaran terkonfirmasi;
- perhitungan bagi hasil 80:20 dari pesanan yang telah dibayar;
- *prototyping* 2 iterasi.

**RM2/T2, evaluasi.** Pengujian *black-box* (pemenuhan kebutuhan fungsional) dan UAT (penerimaan pengguna) dengan 10 responden dari 4 peran.

**Batasan (I.4) yang membentuk desain:**

| No | Batasan | Akibat untuk sistem |
|---|---|---|
| 1 | Menu 13 gerai + bar minuman milik pengelola; bar tanpa 80:20 | Bar masuk katalog, tetapi dikecualikan dari bagi hasil |
| 2 | Alur dari pilih menu sampai pesanan diterima dan diproses gerai, plus ringkasan bagi hasil; pengantaran tetap manual | Status pesanan gerai berhenti di "masuk antrean persiapan" |
| 3 | Berdiri sendiri, tanpa integrasi POS | Tidak ada impor atau ekspor ke POS |
| 4 | QRIS lewat Midtrans Core API *sandbox*; tanpa produksi, dana riil, *refund*, atau *payout* | Satu adaptor Midtrans, mode *sandbox* |
| 5 | Tunai tidak lewat Midtrans; kasir mengonfirmasi di sistem | Aktor dan alur kasir baru |
| 6 | Penyaluran dana, pajak, *refund*, biaya layanan, listrik, air, dan jaminan di luar sistem | Bagi hasil hanya dihitung dan disajikan |
| 7 | Uji fungsional + penerimaan; tanpa uji beban atau keamanan lanjutan; dampak antre dan rekap tidak diukur; data uji dari menu GMFS | Seed memakai menu asli GMFS |
| 8 | Rekomendasi menu, personalisasi, dan iklan di luar cakupan | Masuk saran Bab VI |

Pembayaran kartu juga di luar cakupan (K-26, 2 Des).

**Akses dan peran (I.1, III.2.3).**
- Pelanggan membuka sistem lewat peramban, dengan memindai kode QR di meja atau dari tablet di lokasi. Tidak ada anjungan mandiri khusus.
- Aktor sistem: Pelanggan, Kasir, Penyewa gerai, dan Pengelola. Midtrans berperan sebagai sistem eksternal.

**Bab I juga menjanjikan dua isi dasbor:**
- Dasbor gerai menampilkan pesanan lunas beserta **pendapatan gerai itu**.
- Dasbor pengelola menampilkan bagi hasil 80:20 seluruh gerai **untuk periode yang dipilih** (misalnya per minggu).

---

## 2. Kondisi saat ini (audit 11 Des 2026)

> **Pembaruan 11 Des 2026 (sore):** selisih S-01 sampai S-10 sudah ditutup di branch `feat/blade-prototype`. Yang sudah ada: halaman Blade untuk pelanggan (QR meja, katalog, keranjang lintas gerai, QRIS atau tunai, status per gerai), kasir, gerai (pesanan sendiri, antrean, pendapatan per periode), dan pengelola (rekap 80:20 per periode, bar terpisah); login sesi per peran; data contoh 13 gerai + bar. Ada 61 tes dan 364 *assertion*, semuanya lulus (termasuk rekap mulai pukul 00.00 WIB dan reset keranjang tablet yang ditinggal). Nilai sementara: batas tunai 30 menit (K-19), 40 meja, dan menu *placeholder* (P0-02). Tabel di bawah dipertahankan sebagai catatan audit pagi.

### 2.1 Yang sudah ada dan terverifikasi

| Bagian | Isi | Bukti |
|---|---|---|
| Backend | Laravel 13, PHP 8.5. Layanan `CartService`, `CheckoutService`, `PaymentService`, `SettlementService`, `MidtransGateway`; perintah `checkouts:expire`, `payments:reconcile`, `payments:demo-charge`, `payments:simulate` | `backend/app/` |
| Aturan inti | Harga dan total dari server; uang dalam rupiah bulat; pesanan dipecah per gerai saat penyelesaian pesanan (unik `checkout_id, tenant_id`); status bayar monoton; notifikasi Midtrans diverifikasi tanda tangan dan kebal duplikat; kedaluwarsa 15 menit; isolasi gerai lewat `visibleTo()` dan *policy*; 80:20 disimpan saat lunas (`intdiv`, dibulatkan ke bawah, sesuai K-25) | PRD bagian 4 |
| Rekap per periode | `SettlementService::summary(from, to)` sudah menerima rentang tanggal | `backend/app/Services/SettlementService.php` |
| Tes | **43 tes, 242 *assertion*, lulus** (dijalankan ulang 11 Des 2026, SQLite) | `php artisan test` |
| Bukti konkurensi | `break-it.php` (PostgreSQL 17.6, 4 proses), `mutation-check.php` (8 dari 9 pengaman terbukti) | `docs/EVIDENCE.md` |
| Frontend | React 19 SPA: `Kiosk.tsx`, `TenantDashboard.tsx`, `OperatorDashboard.tsx` dengan token *bearer* | `frontend/src/pages/` |

Prototipe ini adalah **prototipe awal** yang disebut di III.2.3. Selama *communication* iterasi 1 (Des 2026 sampai Jan 2027), prototipe ini dipakai sebagai media penggalian kebutuhan. Jadi prototipe harus tetap bisa dijalankan sampai Januari.

### 2.2 Selisih kode terhadap naskah

| ID | Naskah meminta | Kode sekarang | Kapan ditutup |
|---|---|---|---|
| S-01 | Laravel *full-stack* (Blade), keputusan 27 Nov | API JSON + React SPA | Iterasi 1 (I1-01 sampai I1-03, I1-14) |
| S-02 | Nomor meja tercatat dan diteruskan ke gerai | Tidak ada `table_number` | I1-05 |
| S-03 | Akses lewat QR per meja atau tablet | Satu halaman *kiosk* | I1-05 |
| S-04 | Pembayaran tunai dikonfirmasi kasir | Hanya QRIS (BR-5, BR-12) | I1-09, I1-10 |
| S-05 | Aktor kasir | Peran `operator` dan `tenant` saja | I1-03, I1-10 |
| S-06 | Bar di katalog, tanpa 80:20 | Semua pesanan dikenai 80:20 (BR-10, invarian 8) | I1-06 (saat lunas), I2-02 (rekap) |
| S-07 | Dasbor gerai menampilkan pendapatan gerai | Gerai dilarang membaca rekap (BR-9, keputusan D4 di BACKLOG) | I2-01 |
| S-08 | Login per peran untuk dasbor | Token *bearer* hasil *seed* | I1-03 (kasir), I2-04 (semua peran) |
| S-09 | Data uji dari menu gerai GMFS | *Placeholder* 13 gerai | P0-07, I1-04 |
| S-10 | Istilah naskah: pemesanan mandiri, gerai, pujasera | "Kiosk" di UI, README, AGENTS | I1-15 |


### 2.3 Pencocokan dengan naskah final 18 Des 2026 (26 Des 2026)

Sejak 16 Des, Bab I sampai III tidak lagi menyebut fitur (D-36): naskah hanya memuat masalah pemesanan, pembayaran, dan rekap bagi hasil. QRIS, tunai, nomor meja, dan pemecahan pesanan tetap berlaku sebagai isi Bab IV, jadi bagian 1 di atas dibaca sebagai rencana kebutuhan, bukan kutipan naskah. Jumlah iterasi juga tidak dikunci lagi di Bab III (D-31).

| Naskah | Selisih di web | Perbaikan |
|---|---|---|
| Batasan 1: 13 gerai **dan** bar minuman milik pengelola | Halaman menu dan ringkasan menulis "14 gerai" | Bar tidak dihitung sebagai gerai |
| I.1, I.5: rekap untuk satu periode tanpa menyalin struk | Gerai tanpa penjualan hilang dari rekap; tidak ada berkas rekap | Semua gerai aktif tampil, pilihan 2 minggu terakhir, cetak dan unduh CSV |
| II.1.4: penjualan per gerai dapat ditelusuri | Angka rekap tidak terhubung ke pesanannya; riwayat memakai waktu pesan, rekap memakai waktu bayar | Nama gerai membuka daftar pesanan lunasnya; riwayat lunas memakai waktu bayar |
| I.1: status bayar tidak bergantung pada bon kertas | Pelanggan yang kembali ke menu kehilangan halaman pesanannya | Pesanan dari peramban itu tampil di menu dan beranda |
| I.5: pengelola memantau pesanan dan status bayarnya | Ringkasan hanya berisi jumlah | Tabel pesanan terbaru beserta status bayar |
| Transaksi adalah inti; menu dan stok adalah *deliver more* (DM-15, DM-16) | Tercampur dalam satu baris tab | Navigasi staf dipisah: Transaksi, lalu Menu dan stok |

**Batas hari rekap** (keputusan Afif, 26 Des): jamnya dibuat bisa diatur lewat `RECAP_DAY_START_HOUR` di `backend/.env`, nilai awal 0 (pukul 00.00). Alasannya, GMFS buka pukul 17.00 dan paling ramai sekitar pukul 24.00 (I.1), sehingga ganti tanggal pukul 00.00 membagi satu malam ke dua tanggal. Lampiran B No. 14 hanya mencatat "sistem kasir ditutup setiap hari" tanpa jam, dan No. 17 hanya jam buka. Jamnya masih perlu ditanyakan ke supervisor kasir, misalnya bersama konfirmasi WA T-40.

---

## 3. Keputusan yang masih terbuka

Default dipakai sampai Afif atau Deki memutuskan lain. Keputusan yang mengubah naskah dicatat di `TA_MANAJEMEN-KERJA.md` bagian 3.

| ID | Keputusan | Default sementara | Letak di naskah | Batas waktu |
|---|---|---|---|---|
| P-07 | Basis data (**selesai**, Tabel III-1 naskah final) | PostgreSQL 17, karena bukti konkurensi sudah memakai PG; SQLite tetap untuk tes cepat | Tabel III-1 (masih [CEK]) | Sebelum ERD, Feb minggu 1 |
| K-19 | Batas waktu penyelesaian pesanan tunai | QRIS 15 menit (sudah ada). Tunai memakai batas sendiri; angkanya diputuskan setelah observasi (berapa lama pelanggan ke kasir) | Aturan bisnis, pindah ke Bab IV | SRS iterasi 1, Jan minggu 4 |
| K-25 | Pembulatan bagian pengelola | Sudah sesuai kode: `intdiv(total × 20, 100)`, sisa untuk gerai | Bab IV | Tinggal konfirmasi pengelola saat *member checking* |
| P-02 | Daftar gerai (**jumlah selesai 18 Des: 13 gerai**; nama di *seed* memakai 13 merek makanan pada struk kasir sejak 26 Des; menu dan harga masih contoh) | Ikuti 13 + bar; Aice, Shisa Bul-Bul, Friendship Coffee Vodka dikonfirmasi milik siapa | I.1, Batasan 1 | Saat observasi Des |
| PL-01 | Siapa yang memproses pesanan bar | Staf bar memakai dasbor gerai dengan akun gerai "Bar", tanpa bagi hasil | Tidak disebut; aktor tetap 4 | SRS iterasi 1 |
| PL-02 | Cara bar dikecualikan dari bagi hasil | Kolom penanda di `tenants` (mis. `revenue_share_applies`), sehingga pesanan bar disimpan tanpa bagian 80:20 dan ditampilkan sebagai baris terpisah di rekap | Batasan 1 | *Modeling quick design* iterasi 1 |
| PL-03 | Kapan pemindahan ke Blade dimulai | **Diputuskan 11 Des 2026 (Afif): prototipe Blade dengan skenario lengkap keempat peran dibangun sekarang.** Prototipe ini menggantikan versi React sebagai media penggalian kebutuhan *communication* iterasi 1. Hasil lapangan dan SRS tetap bisa mengubahnya pada *construction* Feb sampai Mar | Gantt: *construction* Feb minggu 3 sampai Mar minggu 2 | Selesai |
| PL-04 | Menampilkan QR QRIS di Blade | Satu skrip kecil `qrcode` lewat Vite di halaman pembayaran, atau pustaka PHP pembuat QR. Pilih yang lebih sedikit menambah dependensi | Tidak ada | I1-08 |
| PL-05 | Tampilan | **Blade + satu berkas CSS (`public/css/app.css`), tanpa proses build, tanpa paket komponen UI, tanpa Livewire** (keputusan 11 Des 2026). Arah visual dari `docs/GMFS Self-Order Checklist UI UX Ringkas dan Arah Visual.md` (sudah memakai "kiosk"; sesuaikan ke QR meja) | Kerangka tampilan di Figma | *Modeling quick design* iterasi 1 |
| PL-06 | Nasib API JSON dan SPA React | **Diputuskan 11 Des 2026 (Afif): Laravel saja, tanpa React dan tanpa Livewire**, agar setiap bagian dapat dijelaskan saat sidang. `frontend/` sudah dihapus (riwayat tetap di git). Sisa: rute API JSON lama masih ada karena dijaga tes; menghapusnya berarti menghapus tes, jadi menunggu persetujuan | Tidak ada | Sebelum *construction* iterasi 1 |
| PL-07 | Tempat log prompt (PPR-04) | `docs/devlog/` di repo (tidak memuat data responden) | Tidak ada; khusus *paper* | Sebelum commit kode pertama |
| P-01 | Lampiran Pendukung AI (wajib di template) vs keputusan naskah tidak menyebut AI | Ikuti keputusan 4 Des (tidak disebut) | Lampiran, Bab IV | Tanya Deki sebelum penulisan Bab IV (Mar minggu 1); jawabannya menentukan daftar lampiran R-08 |
| K-20 sampai K-29 | Asumsi Bab III yang belum dikonfirmasi pembimbing (rincian dan letak kalimatnya di `TA_MANAJEMEN-KERJA.md` 2.2) | Ikuti naskah | Bab III | Bimbingan sebelum sidang proposal |

---

## 4. Jadwal (Tabel III-5 naskah)

"Minggu ke-n" artinya tanggal 1 sampai 7, 8 sampai 14, 15 sampai 21, dan 22 sampai akhir bulan. **Hari ini 11 Des 2026 = Des minggu 2.**

| Tahap | Kegiatan | Minggu (naskah) | Perkiraan tanggal |
|---|---|---|---|
| Proposal | Studi literatur | Sep 3 sampai Des 2 | sampai 14 Des 2026 |
| Proposal | Penyusunan Bab I sampai III dan bimbingan | Okt 1 sampai Des 4 | sampai 31 Des 2026 |
| Proposal | **Sidang proposal** | Jan 1 | 1 sampai 7 Jan 2027 |
| Iterasi 1 | *Communication* (wawancara gerai, observasi, SRS) | Des 1 sampai 3, lalu Jan 2 sampai 4 | 1 sampai 21 Des 2026, 8 sampai 31 Jan 2027 |
| Iterasi 1 | *Quick plan* + *modeling quick design* | Feb 1 sampai 2 | 1 sampai 14 Feb 2027 |
| Iterasi 1 | *Construction of prototype* | Feb 3 sampai Mar 2 | 15 Feb sampai 14 Mar 2027 |
| Iterasi 1 | Pengujian dan umpan balik (*black-box*, UAT pelanggan + kasir) | Mar 3 sampai 4 | 15 sampai 31 Mar 2027 |
| Iterasi 2 | *Communication* (umpan balik iterasi 1) | Apr 1 | 1 sampai 7 Apr 2027 |
| Iterasi 2 | *Quick plan* + *modeling quick design* | Apr 2 | 8 sampai 14 Apr 2027 |
| Iterasi 2 | *Construction of prototype* | Apr 3 sampai Mei 2 | 15 Apr sampai 14 Mei 2027 |
| Iterasi 2 | Pengujian dan umpan balik (*black-box*, UAT gerai + pengelola) | Mei 3 sampai 4 | 15 sampai 31 Mei 2027 |
| Pelaporan | Penyusunan Bab IV sampai VI | Mar 1 sampai Jun 2 | 1 Mar sampai 14 Jun 2027 |
| Pelaporan | **Sidang akhir** | Jun 4 | 22 sampai 30 Jun 2027 |

**Kalender.** Kuliah ganjil berakhir 9 Jan 2027. Tidak ada kuliah dari 10 Jan sampai 21 Feb, dengan registrasi genap 1 sampai 12 Feb. Kuliah genap dan TA mulai 22 Feb 2027. Kalender Maret sampai Juni 2027 belum terbit, jadi cek ulang begitu SK kaldik baru keluar.

**Cadangan waktu.** Jika iterasi 2 belum diterima, satu putaran perbaikan (III.2.7) jatuh di Jun minggu 1 sampai 2, bersamaan dengan finalisasi bab. Cadangan ini tipis, jadi UAT iterasi 2 jangan sampai mundur dari Mei.

---

## 5. Fase 0: sekarang sampai sidang proposal (11 Des 2026 sampai 7 Jan 2027)

### 5.1 Mendesak (Des minggu 2 sampai 3)

Naskah menyebut observasi pada **minggu pertama dan kedua Desember**, dan minggu kedua sedang berjalan.

| ID | Tugas | Keluaran | Rujukan |
|---|---|---|---|
| P0-00 | **Sebelum turun lapangan**: pangkas `TUGAS AKHIR/10_METOPEN/03_Data-Lapangan/Instrumen-Pengumpulan-Data.md` (versi 19 Nov) agar sama dengan III.3.1. Instrumen C (observasi): 2 sesi tanpa durasi 60 sampai 90 menit, tanpa target 30 rombongan; lembar memuat profil lokasi, alur pesan dan bayar, serta antrean gerai dan kasir. Lembar tally rombongan dan sampling 15 menit hanya *deliver more* (DM-05). Instrumen F (gerai): paling lama 10 menit, minimal 3 gerai, tanpa angka omzet. Instrumen D (kuesioner) dan G (*intercept*) tidak dipakai (D-2). Hasil pangkasan menjadi bahan Lampiran A dan C | Lembar observasi dan pedoman wawancara gerai yang sesuai naskah | III.3.1, D-2 |
| P0-01 | **Observasi nonpartisipan, 2 sesi**: jam ramai akhir pekan dan jam biasa hari kerja. Isi lembar observasi (profil lokasi, alur pesan dan bayar, antrean gerai dan kasir). Tanya singkat pengunjung yang bersedia tanpa mencatat identitas; foto suasana tanpa wajah jelas | Lembar observasi terisi (bahan Lampiran C), catatan alur *as-is* | III.3.1 |
| P0-02 | Saat observasi, catat juga: **jumlah meja dan penomorannya** (untuk QR meja), papan menu semua gerai dan bar (foto), jumlah kasir per shift, dan siapa penyusun rekap bagi hasil | Data seed menu; mengisi [DATA] kasir per shift di III.4.2 | S-02, S-09, Tabel III-4 |
| P0-03 | **Wawancara penyewa gerai, minimal 3 gerai berjenis menu berbeda**, paling lama 10 menit, dengan persetujuan, kode T1, T2, dst. Fokus pada proses, bukan omzet. Tunjukkan prototipe awal setelah pertanyaan terbuka | Transkrip T1 sampai T3 | III.3.1, Tabel III-2 no. 2 |
| P0-04 | **T-40**: kirim konfirmasi WA ke supervisor kasir atas pernyataan informan pendukung. Simpan tangkapan layar, catat di Evidence-Map §12, lalu ubah "akan" menjadi "telah" di III.3.1 | Bukti konfirmasi | Berkas konfirmasi WA (T-40) di `TUGAS AKHIR/10_METOPEN/03_Data-Lapangan/` |
| P0-05 | Konfirmasi status Aice, Shisa Bul-Bul, Friendship Coffee Vodka (P-02) | Daftar gerai final | P-02 |
| P0-06 | Pastikan prototipe awal bisa didemokan di lokasi: `migrate:fresh --seed`, kunci *sandbox* di `backend/.env` masih berlaku, dan `payments:simulate` jalan. Bawa di laptop atau tablet | Demo siap | III.2.3 |

### 5.2 Proposal (sampai 31 Des)

| ID | Tugas | Rujukan |
|---|---|---|
| P0-07 | **T-43**: buka naskah di Word, setujui *Update Field*, cek Gambar III-1 v7 dan istilah, balas atau *resolve* 10 komentar Deki | Kanban |
| P0-08 | Tutup penanda di naskah: 12 [CEK] dan 5 [DATA]. Yang wajib sebelum sidang: halaman pengesahan (tanggal, gelar, NIP/NIDN, penandatangan), redaksi orisinalitas, Sugiyono (C-07, dafpus), notasi *Crow's Foot* (T-41), Ibrahim (C-04), P-07 di Tabel III-1, jumlah kasir per shift (dari P0-02), tanggal akses Laravel | Penanda di docx |
| P0-09 | Bawa ke bimbingan: K-19 sampai K-29, P-07, P-08 (ulasan Maps di Bab I), P-06 (daftar simbol), B-27b, PPR-02 (*paper*) | `TUGAS AKHIR/10_METOPEN/Kerja_Bimbingan_Pertanyaan_Lanjutan_2026-11-27.md` |
| P0-10 | Diagram final di Visual Paradigm: Gambar I-1 *fishbone* (C-01) dan Gambar III-1 (T-39) | `TUGAS AKHIR/30_VISUAL PARADIGM/` |
| P0-11 | Bahan presentasi sidang proposal (Bab I sampai III) dan latihan tanya jawab: alasan *prototyping*, triangulasi, kriteria UAT, *multi-tenant* | Sidang Jan minggu 1 |

### 5.3 Persiapan teknis (boleh paralel, tidak mengubah naskah)

| ID | Tugas | Keterangan |
|---|---|---|
| P0-12 | **PPR-04, gerbang sebelum commit kode pertama**: siapkan protokol log (bagian 11), templat log, skrip ukur per commit, dan catat versi PHP, Laravel, alat, dan model | Data ini tidak bisa dikumpulkan mundur |
| P0-13 | Putuskan P-07 lalu siapkan PostgreSQL lokal (`.env.example` diperbarui) | Bisa juga di Jan |
| P0-14 | Sinkronisasi dokumen tahap 1: tandai di AGENTS.md dan PRD bahwa arah sudah Blade, ada kasir, dan ada bar (kode belum diubah) | Bagian 13 |

---

## 6. Iterasi 1: sisi pelanggan dan pembayaran (Des 2026 sampai Mar 2027)

Cakupan rencana (Tabel cakupan iterasi di `TUGAS AKHIR/10_METOPEN/01_Draf/2026-12-02_Revisi-Komentar-Deki/Pindah-ke-Bab-IV_2026-12-02.md`):
- akses lewat QR meja atau tablet, dengan nomor meja tercatat pada pesanan;
- katalog lintas gerai;
- keranjang tunggal;
- penyelesaian pesanan dengan pemecahan per gerai;
- QRIS Midtrans *sandbox* dan konfirmasi tunai oleh kasir;
- halaman status pesanan.

Penguji dan pemberi umpan balik: **pelanggan dan kasir**.

### 6.1 *Communication* (Des minggu 1 sampai 3, Jan minggu 2 sampai 4)

- **Masukan:** rumusan masalah, landasan teori Bab II, dan prototipe awal.
- **Kegiatan:**
  1. Laksanakan P0-01 sampai P0-03, lalu wawancara lanjutan supervisor kasir dengan memperlihatkan prototipe (Jan).
  2. Olah data dengan langkah III.3.2:
     - transkrip, dengan setiap pernyataan ditandai "dialami sendiri" atau "didengar";
     - pengodean dan pengelompokan per tema (alur pemesanan, pembayaran, rekap, bagi hasil);
     - triangulasi minimal 2 sumber atau teknik; temuan dari satu sumber tidak dijadikan kebutuhan;
     - BPMN *as-is*, lalu *to-be*;
     - kebutuhan fungsional, nonfungsional, dan aturan bisnis, masing-masing berkode dan bersumber.
  3. Susun **SRS v1**, lalu lakukan *member checking*: SRS ke pengelola (terutama 80:20 dan bar), kebutuhan kasir ke kasir, kebutuhan gerai ke narasumber gerai.
- **Keluaran:** SRS v1 tervalidasi. Isinya daftar aktor, FR, NFR, aturan bisnis, dan matriks sumber (kebutuhan, kode, sumber 1, sumber 2).
- **Tempat:** `TUGAS AKHIR/60_ITERASI/I1/` (usulan; buat saat mulai). Transkrip mengikuti tempat bukti lapangan yang sudah ada (`20_REFERENSI/Bukti-Lapangan/`, `10_METOPEN/03_Data-Lapangan/`).

**Draf kebutuhan fungsional untuk diuji di lapangan.** Daftar ini belum final; kode final ditetapkan di SRS.

| Kode draf | Kebutuhan | Aktor | Iterasi |
|---|---|---|---|
| FR-01 | Membuka menu lewat QR meja atau tablet, dengan nomor meja terbaca atau diisi | Pelanggan | 1 |
| FR-02 | Melihat katalog semua gerai dan bar | Pelanggan | 1 |
| FR-03 | Mengisi satu keranjang dari beberapa gerai; harga dan total dihitung server | Pelanggan | 1 |
| FR-04 | Menyelesaikan pesanan dan memilih QRIS atau tunai; pesanan dipecah per gerai | Pelanggan | 1 |
| FR-05 | Membayar QRIS (*sandbox*) dan menerima konfirmasi otomatis lewat notifikasi atau rekonsiliasi | Pelanggan, Midtrans | 1 |
| FR-06 | Melihat status pesanan per gerai | Pelanggan | 1 |
| FR-07 | Masuk sebagai kasir, mencari pesanan tunai yang belum dibayar, lalu mengonfirmasi pembayaran | Kasir | 1 |
| FR-08 | Menolak konfirmasi atau notifikasi ganda dan pembayaran untuk pesanan yang kedaluwarsa | Sistem | 1 |
| FR-09 | Menyimpan bagian 80:20 saat lunas; bar tidak dikenai | Sistem | 1 |
| FR-10 | Masuk sebagai penyewa gerai dan melihat hanya pesanan lunas milik gerainya, beserta nomor meja | Penyewa gerai | 2 |
| FR-11 | Memasukkan pesanan lunas ke antrean persiapan; pesanan belum lunas ditolak | Penyewa gerai | 2 |
| FR-12 | Melihat pendapatan gerai sendiri per periode | Penyewa gerai | 2 |
| FR-13 | Melihat rekap penjualan dan bagi hasil 80:20 per gerai untuk periode yang dipilih, dengan bar sebagai baris tanpa bagi hasil | Pengelola | 2 |
| FR-14 | Akses berdasarkan peran; gerai tidak bisa membaca data gerai lain | Sistem | 2 |

**Draf kebutuhan nonfungsional:**
- uang dalam rupiah bulat;
- harga dan identitas gerai dari server;
- antarmuka pelanggan terbaca di ponsel dan tablet;
- kunci Midtrans hanya di server;
- semua halaman berbahasa Indonesia.

### 6.2 *Quick plan* (Feb minggu 1)

- **Masukan:** SRS v1.
- **Kegiatan:** beri prioritas setiap kebutuhan, lalu kelompokkan per iterasi mengikuti alur pesanan. Kebutuhan baru yang masih di dalam batasan boleh masuk iterasi 2; yang di luar batasan dicatat sebagai saran.
- **Keluaran:** rencana cakupan iterasi (bahan Bab IV), dan daftar tugas I1-xx diperbarui.

### 6.3 *Modeling quick design* (Feb minggu 1 sampai 2)

- **Masukan:** SRS v1 dan rencana cakupan.
- **Keluaran:** model yang dibuat di Visual Paradigm, kerangka tampilan di Figma (bukan Mermaid atau draw.io; `docs/DIAGRAMS.md` hanya draf lama). Semua masuk Bab IV.

| Model | Isi minimal | Iterasi |
|---|---|---|
| BPMN *as-is* dan *to-be* | Pesan, bayar (QRIS dan tunai), teruskan ke gerai, rekap | 1 (diperbarui di 2) |
| *Use case* + deskripsi | 4 aktor + Midtrans | 1 (lengkap di 2) |
| *Activity* | Pesan lintas gerai sampai bayar; konfirmasi tunai; pemrosesan oleh gerai | 1, 2 |
| *Sequence* | Penyelesaian pesanan lintas gerai; notifikasi bayar yang aman bila dikirim berulang; konfirmasi tunai; rekap bagi hasil | 1, 2 |
| *State machine* | Status penyelesaian pesanan (`unpaid`, `paid`, `expired`, `cancelled`) dan pesanan gerai (`unpaid`, `paid`, `queued`, `cancelled`) | 1 |
| *Class* | Kelas utama | 1 (diperbarui di 2) |
| ERD | Tambahan dari skema sekarang: nomor meja, metode bayar, konfirmasi kasir (siapa dan kapan), penanda bar | 1 |
| Kerangka tampilan | Halaman pelanggan dan kasir (iterasi 1), gerai dan pengelola (iterasi 2) | 1, 2 |

Keputusan arsitektur yang ditulis di tahap ini: skema bersama dengan `tenant_id`, pemisahan dijaga otorisasi server dan dibuktikan lewat uji (teks lengkap ada di berkas Pindah-ke-Bab-IV bagian 3). Putuskan juga PL-02 dan PL-05.

### 6.4 *Construction of prototype* (Feb minggu 3 sampai Mar minggu 2)

- **Masukan:** rancangan dan SRS.
- **Keluaran:** *working prototype* yang terhubung ke basis data.
- **Aturan kerja:**
  - satu tugas, tes, dan `vendor/bin/pint`, lalu satu commit berawalan ID;
  - log PPR-04 aktif;
  - zona inti (pemecahan pesanan, pembayaran, transisi status, bagi hasil, otorisasi) dikerjakan dengan tes lebih dulu;
  - jangan menghapus atau melemahkan tes tanpa izin Afif.

| ID | Tugas | Tutup selisih | Selesai bila |
|---|---|---|---|
| I1-01 | Fondasi Blade: *layout*, aset Vite, rute web, halaman galat berbahasa Indonesia | S-01 | Halaman kosong tampil |
| I1-02 | Pindahkan alur yang sudah ada ke *controller* Blade yang memanggil layanan yang sama (`CartService`, `CheckoutService`, `PaymentService`). Layanan dan model tidak ditulis ulang | S-01 | Tes lama tetap hijau |
| I1-03 | Autentikasi sesi + *middleware* peran (`kasir` dulu); *seed* akun kasir | S-05, S-08 | Tes akses kasir |
| I1-04 | *Seed* menu asli GMFS: 13 gerai + bar dari foto papan menu (P0-02). Harga rupiah bulat; *seeder* idempoten | S-09 | Katalog sesuai data lapangan |
| I1-05 | Nomor meja: kolom di penyelesaian pesanan, wajib diisi, divalidasi terhadap jumlah meja; URL per meja (mis. `/meja/12`) untuk kode QR; isian manual untuk tablet. Gambar QR dibuat sekali dan dicetak | S-02, S-03 | Nomor meja muncul di pesanan gerai |
| I1-06 | Penanda bar (PL-02). `markPaid` tidak menyimpan 80:20 untuk pesanan bar | S-06 | Tes: pesanan campuran gerai + bar, bagian bar tidak dikenai 80:20 |
| I1-07 | Halaman katalog, keranjang (disimpan di sesi server), dan penyelesaian pesanan. Kunci idempotensi dari token formulir, sehingga kirim ulang formulir tidak membuat pesanan ganda | S-01 | Tes idempotensi lama tetap hijau |
| I1-08 | Halaman bayar QRIS (PL-04) dan halaman status pesanan per gerai dengan muat ulang berkala | S-01 | Uji jalan dengan simulator *sandbox* |
| I1-09 | Metode tunai: penyelesaian pesanan tunai tidak membuat *payment attempt* Midtrans; pelanggan diberi kode untuk ditunjukkan ke kasir; batas waktu tunai sesuai K-19 | S-04 | Tes alur tunai |
| I1-10 | Halaman kasir: cari pesanan tunai belum lunas (kode atau nomor meja), lalu konfirmasi. Jalur lunas memakai pengaman yang sama dengan `markPaid` (kunci baris, `already_paid`, tolak bila kedaluwarsa), mencatat kasir dan waktu, dan menolak konfirmasi kedua | S-04, S-05 | Tes: konfirmasi ganda tidak berefek; pesanan kedaluwarsa ditolak |
| I1-11 | Rute notifikasi Midtrans tetap di `routes/api.php`, dikecualikan dari CSRF; tanda tangan dan duplikat tidak berubah | Invarian 5, 6 | `PaymentNotificationTest` hijau |
| I1-12 | **Prasyarat UAT G-01:** status QRIS sampai ke sistem yang berjalan di laptop tanpa *tunnel*, lewat `php artisan schedule:work` (`payments:reconcile` tiap 2 menit) atau tombol "cek status" yang memanggil Get Status. *Tunnel* hanya cadangan | G-01 | Bayar di simulator, status berubah dalam ≤2 menit |
| I1-13 | **Prasyarat UAT G-02:** jalankan server di jaringan lokal (`--host=0.0.0.0`), uji dari ponsel dan tablet; siapkan perangkat cadangan untuk responden | G-02 | Diuji dari 2 perangkat |
| I1-14 | Setelah setara: hapus `frontend/` dan rute API yang tidak dipakai (PL-06) | S-01 | Build dan tes bersih |
| I1-15 | Istilah: UI, README, dan AGENTS memakai "pemesanan mandiri", "gerai", "pujasera"; "kiosk" dibuang dari teks yang dilihat pengguna | S-10 | Tidak ada "kiosk" di tampilan |
| I1-16 | Sinkronisasi dokumen tahap 2 (bagian 13) di commit yang sama dengan perubahan perilaku | Aturan AGENTS | PRD, API, dan AGENTS cocok dengan kode |

### 6.5 Pengujian dan umpan balik (Mar minggu 3 sampai 4)

**Urutan wajib** (rincian bagian 9 dan 10):
1. Pengujian *black-box* putaran pertama.
2. Perbaiki cacat mayor dan uji ulang.
3. UAT pelanggan (5) dan kasir (1).
4. Wawancara singkat.
5. Isi log umpan balik.
6. Putuskan diterima atau tidaknya bersama pengguna.

- **Alur utama iterasi 1:** memesan dari dua gerai, membayar dengan QRIS, dan mengonfirmasi pembayaran tunai.
- **Masukan:** *working prototype* dan SRS.
- **Keluaran:** dokumen kasus uji iterasi 1, hasil UAT iterasi 1, dan log umpan balik iterasi 1.
- **Jika belum diterima:** perbaikan dibawa ke iterasi 2 bersama cakupan barunya.
- **Gerbang sebelum UAT:** tidak ada cacat mayor, G-01 dan G-02 lulus, dan skenario serta pedoman wawancara (Lampiran D) **sudah diperiksa pembimbing** (K-29). Kirim ke Deki paling lambat Mar minggu 2.

---

## 7. Iterasi 2: sisi gerai dan pengelola, plus perbaikan iterasi 1 (Apr sampai Mei 2027)

Penguji dan pemberi umpan balik: **penyewa gerai (3) dan pengelola (1)**.

### 7.1 *Communication* (Apr minggu 1)

- **Masukan:** hasil uji dan log umpan balik iterasi 1.
- **Kegiatan:** himpun umpan balik lewat WhatsApp dan tatap muka. Gali kebutuhan dasbor gerai dan pengelola dengan memperlihatkan hasil iterasi 1. Perbarui SRS menjadi v2 dan lakukan *member checking* ulang untuk kebutuhan yang berubah.
- **Keluaran:** SRS v2.

### 7.2 *Quick plan* + *modeling quick design* (Apr minggu 2)

- Prioritaskan kebutuhan SRS v2.
- Lengkapi *use case* (gerai dan pengelola), *activity* pemrosesan gerai, *sequence* rekap bagi hasil, *class*, dan ERD.
- Buat kerangka tampilan dasbor gerai dan pengelola.
- Perbarui BPMN *to-be* bila alur berubah.

### 7.3 *Construction of prototype* (Apr minggu 3 sampai Mei minggu 2)

| ID | Tugas | Tutup selisih | Selesai bila |
|---|---|---|---|
| I2-01 | Dasbor gerai: hanya pesanan lunas milik gerai sendiri (query dimulai dari `visibleTo($user)`), rincian item dan nomor meja, tombol masuk antrean persiapan (pesanan belum lunas ditolak), dan **pendapatan gerai sendiri per periode**. Keputusan D4 di BACKLOG dan BR-9 diubah: gerai boleh membaca bagian dirinya, tidak boleh membaca gerai lain | S-07 | Tes isolasi lewat rute web (403 untuk gerai lain) |
| I2-02 | Dasbor pengelola: rekap per gerai untuk periode yang dipilih (bawaan: per minggu) memakai `SettlementService::summary(from, to)`; kolom total, bagian gerai, dan bagian pengelola; **bar sebagai baris terpisah tanpa bagi hasil**; total keseluruhan | S-06 | Tes: periode, bar, dan jumlah bagian = total |
| I2-03 | Pemrosesan pesanan bar sesuai PL-01 | PL-01 | Sesuai SRS v2 |
| I2-04 | Autentikasi per peran untuk keempat peran (pelanggan tanpa login); *seed* akun per gerai; hapus sisa token *bearer* | S-08 | Tes: setiap peran hanya membuka halamannya |
| I2-05 | Perbaikan dari log umpan balik iterasi 1 (cacat minor dan masukan dalam batasan) | | Setiap baris log punya status |
| I2-06 | Sinkronisasi dokumen tahap 3 (bagian 13) | | |

### 7.4 Pengujian dan umpan balik (Mei minggu 3 sampai 4)

- *Black-box* untuk kebutuhan iterasi 2, ditambah **regresi semua kasus uji iterasi 1** (K-28).
- Lalu UAT penyewa gerai (3) dan pengelola (1), wawancara, log, dan keputusan.
- **Alur utama iterasi 2:** memproses pesanan lunas di dasbor gerai dan membaca rekap bagi hasil di dasbor pengelola.
- **Jika belum diterima:** kembali ke *communication* untuk **satu** putaran perbaikan (Jun minggu 1 sampai 2). Masukan yang masih mengubah alur utama setelah itu dicatat sebagai keterbatasan dan saran (K-22).
- Setelah diterima, hasil uji kedua iterasi dirangkum sebagai dasar kesimpulan.

---

## 8. Arsitektur target dan invarian

- **Satu aplikasi Laravel *full-stack*:** Blade untuk semua tampilan; `routes/web.php` untuk pelanggan, kasir, gerai, dan pengelola; `routes/api.php` hanya untuk notifikasi Midtrans.
- **Tetap dipakai:** model, migrasi, layanan, perintah terjadwal, `break-it.php`, `mutation-check.php`, dan 43 tes yang ada (disesuaikan, tidak dilemahkan).
- **Basis data:** sesuai P-07 (default PostgreSQL 17), dengan SQLite di memori untuk tes cepat dan satu putaran tes penuh di PostgreSQL sebelum setiap pengujian iterasi.

**Invarian (pembaruan dari AGENTS.md):**
1. Uang adalah rupiah bulat.
2. Server memegang harga, total, dan identitas gerai.
3. Pesanan dipecah saat penyelesaian pesanan, satu baris per (penyelesaian pesanan, gerai).
4. Status bayar monoton; `paid` final. **Dua jalur menuju lunas**: notifikasi Midtrans atau rekonsiliasi (QRIS), dan konfirmasi kasir (tunai). Keduanya memakai kunci baris dan pengaman `already_paid` serta kedaluwarsa yang sama.
5. Setiap notifikasi diverifikasi tanda tangannya.
6. Kejadian ganda tidak berefek, baik notifikasi maupun konfirmasi kasir.
7. Query pesanan gerai dimulai dari `visibleTo($user)`.
8. Bagi hasil 80/20 disimpan saat lunas (`intdiv`, sisa untuk gerai) **kecuali pesanan bar**, yang disimpan tanpa bagi hasil. Tidak dihitung ulang saat dibaca.
9. Satu adaptor pembayaran elektronik (Midtrans); tunai bukan adaptor, melainkan konfirmasi manusia yang tercatat.
10. Rahasia tinggal di `backend/.env`.

---

## 9. Pengujian *black-box* (RM2, III.4.1)

**Cakupan dan sumber kasus.**
- Diuji: kebutuhan fungsional SRS yang dicakup iterasi berjalan.
- Data uji: menu GMFS, dengan pembayaran di *sandbox*.
- Setiap kasus diturunkan dari kode kebutuhan SRS yang sudah divalidasi pengelola.

**Dokumen kasus uji.** Kolom wajib: kode uji, kebutuhan yang diuji, skenario, data uji, hasil yang diharapkan, hasil aktual, dan status (lulus/gagal). Bukti hasil aktual berupa tangkapan layar atau log. Tempat: `TUGAS AKHIR/60_ITERASI/I<n>/Kasus-Uji_I<n>.xlsx` (usulan). Tes otomatis di repo menjadi bukti pendukung (DM-08), bukan pengganti dokumen ini.

**Empat teknik (ISO/IEC/IEEE 29119-4) dan kasus wajib:**

| Teknik | Kasus minimal |
|---|---|
| *Equivalence partitioning* | Jumlah item valid, 0, dan negatif; akses dengan peran benar vs salah (kasir ke dasbor gerai, gerai ke dasbor pengelola, pelanggan ke halaman kasir) |
| *Boundary value analysis* | Batas kedaluwarsa QRIS (tepat 15 menit dan sesudahnya) dan tunai (K-19); total yang 20%-nya tidak bulat, mis. Rp12.345 → pengelola Rp2.469, gerai Rp9.876, jumlah Rp12.345; nomor meja di luar rentang |
| *State transition testing* | Pesanan belum lunas dimasukkan ke antrean → ditolak; notifikasi yang sama dua kali → satu efek; konfirmasi tunai dua kali → satu efek; bayar setelah kedaluwarsa → `late_payment` / ditolak; urutan notifikasi terbalik |
| *Use case testing* | Pesan dari dua gerai dan bayar sekali (QRIS); pesan lalu bayar tunai di kasir; gerai memproses pesanan lunas; pengelola membaca rekap satu minggu dengan bar |

**Prioritas** (I.1 dan III.4.1): ketepatan pemecahan pesanan, keterpisahan data antargerai, penolakan pemrosesan pesanan belum lunas, dan penolakan pencatatan ganda atas notifikasi atau konfirmasi.

**Cacat.**
- **Mayor:** menghentikan alur utama atau menghasilkan data transaksi salah. Wajib diperbaiki dan diuji ulang sebelum UAT.
- **Minor:** tidak mengubah hasil transaksi, misalnya tampilan. Boleh dibawa ke iterasi berikutnya.

**Ukuran yang dilaporkan.**
- Persentase kebutuhan SRS yang **seluruh** kasus ujinya lulus, untuk putaran pertama dan setelah perbaikan (dilaporkan terpisah), beserta jumlah cacat mayor dan minor per iterasi.
- Iterasi 2 juga melaporkan hasil regresi kasus iterasi 1.

---

## 10. UAT (RM2, III.4.2)

| Peran | Jumlah | Kriteria | Skenario | Iterasi |
|---|---|---|---|---|
| Pelanggan | 5 | Pengunjung GMFS atau calon pengunjung (teman boleh, arahan Deki 26 Nov); **bukan informan pendukung** | Pesan dari dua gerai, bayar sekali dengan QRIS, lihat status | 1 |
| Kasir | 1 | Petugas kasir GMFS asli | Temukan pesanan tunai dan konfirmasi pembayarannya | 1 |
| Penyewa gerai | 3 | Pemilik atau penjaga gerai asli, jenis gerai berbeda | Temukan pesanan milik gerai dan masukkan ke antrean persiapan | 2 |
| Pengelola | 1 | Staf penyusun rekap (mis. supervisor kasir) | Baca rekap penjualan per gerai dan bagi hasil 80:20 untuk satu periode | 2 |

**Pelaksanaan.**
1. Minta persetujuan, lalu beri kode R1, R2, dst.
2. Jelaskan cara pakai secara singkat.
3. Responden menjalankan tugas tanpa dipandu langkah demi langkah; keberhasilan setiap tugas dicatat.
4. Wawancara singkat dengan pedoman Lampiran D.
5. Prototipe dijalankan dari laptop pengembangan; QRIS memakai simulator *sandbox*.

**Pertanyaan wawancara** dikelompokkan ke 5 aspek: *learnability*, *efficiency*, *errors*, *satisfaction*, dan kesesuaian dengan kebutuhan. Ditambah 2 pertanyaan terbuka: bagian yang paling membingungkan dan hal yang perlu ditambah. *Memorability* tidak diukur. **Tanpa kuesioner Likert** (keputusan D-1). Kuesioner atau SUS hanya *deliver more* (DM-01, butuh 10 orang per peran).

**Kriteria diterima.**
- Setiap skenario diselesaikan oleh ≥80% responden perannya. Untuk peran dengan ≤3 orang, **semua** responden harus menyelesaikannya.
- Tidak ada masukan yang menuntut perubahan alur utama.
- Hasil dilaporkan per peran. Jawaban wawancara dikelompokkan per aspek dan tema untuk Bab V.

**Logistik.**
- Kasir dan pengelola masing-masing satu orang, jadi siapkan **dua slot cadangan** (G-03).
- Jadwalkan UAT iterasi 1 di Mar minggu 3 dan iterasi 2 di Mei minggu 3, sehingga minggu ke-4 tersisa untuk ulangan.

**Templat log umpan balik.** Kolom wajib menurut naskah adalah pemberi masukan (disamarkan), tanggal, isi masukan, dan perubahan yang dilakukan. Kolom bantu ditambahkan untuk pelacakan.

| No | Iterasi | Kode responden | Peran | Tanggal | Isi masukan | Kode kebutuhan terkait | Keputusan (ubah / saran pengembangan / tidak diubah) | Perubahan yang dilakukan + commit | Status |
|---|---|---|---|---|---|---|---|---|---|

Keputusan diterima atau tidaknya prototipe dicatat di log ini bersama pengguna iterasi tersebut.

---

## 10b. Inti dan fitur tambahan (diperbarui 26 Des 2026)

Aturan dari Afif (26 Des): **setiap perbedaan dari naskah ditandai sebagai fitur tambahan.** Tandanya ada di tiga tempat: tabel ini, tanda bintang (*) "fitur tambahan, di luar naskah" di halaman staf, dan komentar `Fitur tambahan DM-nn` di kode. Tanda di halaman staf bisa dimatikan saat UAT dengan `MARK_ADDITIONAL_FEATURES=false` di `backend/.env`. Halaman pelanggan tidak diberi label supaya tidak membingungkan pembeli.

**Inti, menjawab masalah di Bab I:**

| Bagian | Dasar di naskah |
|---|---|
| Pesan dari 13 gerai dan bar dalam satu keranjang, dengan nomor meja | I.1 (antre per gerai, nomor meja tidak diperhatikan), Batasan 1 |
| Satu kali bayar, QRIS *sandbox* atau tunai dikonfirmasi kasir | I.1 (pembayaran terpusat), Batasan 5 |
| Pesanan diteruskan per gerai hanya setelah lunas | I.1 (pesanan diantar sebelum dibayar), I.5 butir 3 |
| Pengelola memantau pesanan dan status bayarnya (ringkasan, riwayat) | I.5 butir 4 |
| Rekap penjualan dan bagi hasil 80:20 per periode, bar terpisah | I.1, Batasan 1, I.5 butir 4 |
| Setiap peran hanya membuka halamannya sendiri | III.4.2 (empat peran UAT) |

Naskah sengaja tidak merinci fitur (D-36), jadi cara menjawabnya, termasuk QRIS, tunai, dan kode QR meja, dijelaskan di Bab IV.

**Fitur tambahan, tidak ada di naskah.** Ditulis di Bab IV dengan kalimat seperti "Selain yang direncanakan pada Bab III, ...", dan dicatat di `TA_JANJI-MINIMAL_DELIVER-MORE.md` bagian B. Bab III tidak diubah.

| ID | Fitur | Aturan penting |
|---|---|---|
| DM-15 | Manajemen menu oleh gerai: tambah/ubah menu, harga, keterangan, kategori, tandai habis, arsip | Hanya gerai pemilik yang boleh mengubah; pengelola hanya melihat |
| DM-16 | Stok bahan baku dengan resep dan add-on, terhubung ke ketersediaan menu | Stok dipotong saat pesanan dibuat dan kembali sekali bila kedaluwarsa; tercatat di *ledger*; add-on habis tidak bisa dipilih tetapi menu utamanya tetap bisa dipesan |
| DM-17 | Manajemen pengelola: menu terlaris, bahan menipis, ekspor CSV riwayat, gerai dan akun, akun staf, kategori | Gerai dan akun dinonaktifkan, tidak dihapus; perubahan bagi hasil hanya untuk pembayaran berikutnya |
| DM-18 | Foto menu yang diunggah gerai | Satu foto per menu, opsional; ditulis ulang menjadi JPEG paling besar 800 piksel sehingga data lokasi dari ponsel ikut hilang; tanpa foto, tampil gambar garis |
| DM-19 | Cetak dan unduh CSV rekap bagi hasil | Angkanya sama dengan halaman rekap; hanya untuk pengelola |
| DM-20 | Jam ganti hari rekap bisa diatur (`RECAP_DAY_START_HOUR`) | Hanya mengubah pengelompokan per hari, bukan angka yang tersimpan |
| DM-21 | Kemudahan layar pelanggan: cari menu atau gerai, dan layar bersama yang kembali ke awal | Layar bersama hanya bila nomor meja diketik di halaman awal dan lebarnya minimal 700 px; setelah `SHARED_IDLE_SECONDS` ditanya dulu 20 detik. Ponsel pelanggan tidak pernah dikosongkan |
| DM-22 | Bunyi pesanan baru di kasir dan gerai | Dinyalakan per perangkat, nilai awal mati |
| DM-23 | Rincian bagi hasil per gerai: satu baris per pesanan lunas, bisa dicetak dan diunduh; gerai melihat rincian yang sama untuk dirinya | Jumlahnya selalu sama dengan rekap karena memakai angka yang tersimpan; gerai hanya melihat miliknya (`visibleTo`) |
| DM-24 | Pesanan QRIS yang gagal mendapat kode QR bisa dialihkan ke tunai | Ditolak selama kode QR masih terbuka, supaya satu pesanan tidak dibayar dua kali; jalan menuju lunas tetap konfirmasi kasir |

Fitur ini perlu dasar lapangan agar bisa masuk SRS: pertanyaan tambahan tentang pencatatan bahan dan add-on sudah ditambahkan ke Instrumen F (wawancara gerai). Kalau gerai tidak mencatat bahan sama sekali, DM-16 tetap dilaporkan sebagai fitur opsional yang bisa tidak dipakai (menu tanpa resep tidak dibatasi stok).

## 11. Jalur *paper* (terpisah dari janji TA)

- **Status:** jalur bebas sidang lewat konferensi (PPR-01). Topik AI disetujui Deki. Arah G1/G4 masih menunggu PPR-02.
- **Calon tenggat:** SERA 2027 (makalah 31 Mar 2027) dan ISICO 2027 (16 Apr 2027). Keduanya bertabrakan dengan pengujian iterasi 1 dan *communication* iterasi 2, sehingga **eksperimen G4 baru dijalankan bila Deki setuju dan tidak menggeser Tabel III-5**.
- **PPR-04 (wajib sebelum commit kode pertama, P0-12):**
  1. Satu tugas = satu commit, pesan memuat ID tugas.
  2. Log setiap prompt: tanggal, alat dan model + versi, artefak yang dirujuk, isi, dan jenis (`awal`/`koreksi`, dengan pemicu: sintaks/konfigurasi, logika bisnis, keamanan/standar, tampilan).
  3. Edit manual dibuat sebagai commit terpisah berawalan `manual:` beserta alasannya.
  4. Ukur per commit dengan skrip yang sama, dan simpan keluarannya ke berkas: `php artisan test`, analisis statis, dan skrip invarian.
  5. Kunci dan catat versi PHP, Laravel, model, dan alat.
  6. Versi ringan G1: setiap kali sistem melanggar aturan bisnis, catat aturan mana, bagaimana ketahuannya, dan berapa prompt sampai benar.
- **Spesifikasi eksperimen G4** (S-lengkap, S-minimal, katalog aturan R1..Rn) ditulis sebagai berkas baru di `TUGAS AKHIR/50_PAPER-KONFERENSI/`, bukan menimpa PRD.
- **Prosiding e-Proc** (T-42): isi [DATA] setelah Bab IV dan V.

---

## 12. Pelaporan Bab IV sampai VI (Mar minggu 1 sampai Jun minggu 2)

Struktur mengikuti Sistematika Penulisan (I.6). **Bab IV dan V tidak menyebut AI.** Tambahan di luar janji ditulis dengan kalimat "Selain yang direncanakan pada Bab III, ..." (lihat TA_JANJI bagian B).

| ID | Bab | Isi | Bahan |
|---|---|---|---|
| R-01 | IV, Analisis kebutuhan | Hasil wawancara, observasi, dan studi dokumen; triangulasi; BPMN *as-is*/*to-be*; SRS (aktor, FR, NFR, aturan bisnis termasuk K-19 dan K-25); rencana cakupan iterasi | SRS v1/v2; berkas Pindah-ke-Bab-IV bagian 1 dan 2 |
| R-02 | IV, Perancangan | *Use case*, *activity*, *sequence*, *state machine*, *class*, ERD, kerangka tampilan; keputusan skema `tenant_id` | Visual Paradigm, Figma; Pindah-ke-Bab-IV bagian 3 |
| R-03 | IV, Implementasi per iterasi | Sisi server, tampilan, pemecahan pesanan, alur pembayaran QRIS dan tunai, dasbor gerai dan pengelola; tangkapan layar | Kode, commit per ID |
| R-04 | V, *Black-box* | Persentase FR lulus per iterasi (putaran 1 dan setelah perbaikan), cacat mayor/minor, regresi | Dokumen kasus uji, EVIDENCE.md |
| R-05 | V, UAT | Penyelesaian skenario per peran, temuan wawancara per aspek dan tema, keputusan penerimaan | Lembar UAT, log umpan balik |
| R-06 | V, Diskusi dan keterbatasan | Perbandingan dengan penelitian terdahulu (Tabel II-9 dan II-10); keterbatasan (*sandbox*, satu lokasi, kasir dan pengelola satu orang, dampak antre tidak diukur) | Bab II, log |
| R-07 | VI | Simpulan menjawab RM1 dan RM2; saran (rekomendasi menu, personalisasi, iklan, integrasi POS, *hosting*, penyaluran dana) | |
| R-08 | Lampiran | A pedoman wawancara; B transkrip supervisor kasir + konfirmasi WA; C lembar observasi; D skenario dan pedoman wawancara UAT; ditambah kasus uji dan log umpan balik bila diminta | Folder TA |

---

## 13. Sinkronisasi dokumen repo

| Dokumen | Perubahan | Kapan |
|---|---|---|
| `AGENTS.md` | Judul tanpa "Kiosk"; *layout* (Blade, `frontend/` dihapus); perintah; invarian 4, 6, 8, 9 seperti bagian 8; tugas terbuka diganti rujukan ke bagian 3 | P0-14, I1-16 |
| `docs/PRD.md` | Aktor: Kasir aktif, Penyewa gerai, Pengelola; *stack* Blade + DB P-07; BR-5 (dua jalur lunas), BR-7 (batas tunai), BR-9 (gerai membaca pendapatan sendiri), BR-10 (bar dikecualikan), BR-12 (QRIS + tunai); nomor meja; kriteria penerimaan baru; istilah | I1-16, I2-06 |
| `docs/API.md` | Tinggal notifikasi Midtrans; daftar rute web per peran | I1-14 |
| `docs/BSD.md`, `docs/DIAGRAMS.md` | Tandai sebagai draf lama; diagram final di Visual Paradigm | I1-16 |
| `docs/BACKLOG.md` | Hapus butir yang sudah diputuskan (Midtrans, 13 gerai, *tunnel*); D4 diubah | I2-06 |
| `docs/EVIDENCE.md` | Bagian baru per iterasi: perintah, versi, hasil | Setiap pengujian |
| `README.md` | Cara menjalankan versi Blade; istilah | I1-14 |
| `docs/latbel.md`, `docs/latbel.html`, `docs/Handover ... .md` | Bahan lama; jangan dijadikan sumber | |

---

## 14. Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Observasi dan wawancara gerai mundur dari Des minggu 1 sampai 2 | Naskah menyebut tanggal yang sudah lewat | Jalankan P0-01 sampai P0-03 sekarang; bila mundur, perbarui tanggal di III.3.1 dan Bab I sebelum sidang |
| *Construction* iterasi 1 hanya 4 minggu, padahal harus pindah ke Blade dan menambah fitur | Iterasi 1 terlambat | PL-03: pindahkan fitur lama ke Blade sejak Jan minggu 2; fitur baru menunggu SRS |
| Kasir atau pengelola berhalangan saat UAT | Kriteria "semua responden" tidak terpenuhi | Slot cadangan; jadwalkan jauh hari lewat supervisor kasir |
| Notifikasi Midtrans tidak sampai ke laptop | Skenario QRIS gagal | I1-12 (rekonsiliasi Get Status); *tunnel* sebagai cadangan |
| Kunci *sandbox* kedaluwarsa atau QRIS nonaktif | Demo gagal | Cek di P0-06 dan sebelum setiap UAT |
| Jalur *paper* menyita waktu iterasi | Janji TA terlambat | Prioritas tetap Tabel III-5; G4 hanya setelah persetujuan Deki |
| Kalender Maret sampai Juni 2027 berbeda | Jadwal bergeser | Cek SK kaldik genap begitu terbit |
| Word menimpa tambalan naskah | Progres "hilang" | Tutup Word sebelum naskah ditambal; simpan backup di `90_ARSIP` |

---

## 15. Yang tidak dikerjakan

Daftar ini berlaku kecuali ada keputusan baru:
- produksi Midtrans, dana riil, *refund*, *payout*, pajak, biaya layanan;
- pembayaran kartu;
- integrasi POS;
- uji beban dan uji keamanan lanjutan;
- pengukuran waktu antre atau waktu rekap;
- rekomendasi menu, personalisasi, dan iklan;
- tahap *deployment/delivery* dan sewa VPS (DM-07 hanya bila waktu cukup, dan ditulis di Bab IV, bukan Bab III);
- kuesioner Likert atau SUS sebagai janji;
- Prototype 3;
- Mermaid atau draw.io sebagai diagram final;
- penyebutan AI di naskah.

---

## 16. Matriks keterlacakan janji → rencana

Setiap janji di naskah (TA_JANJI bagian A, keluaran tahap III.2, dan lampiran) harus punya tempat di rencana ini.

| Janji (lokasi naskah) | Bagian rencana |
|---|---|
| Keranjang lintas gerai, satu kali bayar (RM1) | 6.4 I1-07, I1-08, I1-09 |
| Pesanan diteruskan ke gerai dengan nomor meja setelah lunas (RM1) | 6.4 I1-05; 7.3 I2-01; 9 (*state transition*) |
| Bagi hasil 80:20 dari pesanan lunas; bar tanpa 80:20 (RM1, Batasan 1) | 6.4 I1-06; 7.3 I2-02 |
| QRIS Midtrans *sandbox* (Batasan 4) | 6.4 I1-08, I1-11, I1-12 |
| Tunai dikonfirmasi kasir (Batasan 5) | 6.4 I1-09, I1-10 |
| Akses QR meja atau tablet (I.1) | 6.4 I1-05, I1-13 |
| Dasbor gerai dengan pendapatan gerai (I.1, I.5) | 7.3 I2-01 |
| Dasbor pengelola per periode (I.1, I.5) | 7.3 I2-02 |
| Data uji dari menu GMFS (Batasan 7) | 5.1 P0-02; 6.4 I1-04 |
| Dua iterasi, masing-masing ditutup *black-box* lalu UAT (III.2, Gambar III-1) | 6.5; 7.4 |
| Aturan belum diterima: iterasi 1 dibawa ke iterasi 2; iterasi 2 satu putaran perbaikan (III.2, III.2.7) | 6.5; 7.4; 4 (cadangan) |
| Identifikasi masalah, studi literatur (III.2.1, III.2.2) | Sudah dilaksanakan; 5.2 |
| *Communication*: prototipe awal sebagai media, SRS (III.2.3) | 5.1 P0-06; 6.1 |
| 4 aktor + Midtrans (III.2.3) | 6.1 (draf FR); 8 |
| Wawancara WhatsApp dan tatap muka; transkrip (III.2.3, III.3.2) | 6.1; 7.1 |
| *Quick plan*: rencana cakupan per iterasi (III.2.4) | 6.2; 7.2; 12 R-01 |
| 8 model di Visual Paradigm + kerangka tampilan di Figma; keputusan arsitektur (III.2.5) | 6.3; 7.2; 12 R-02 |
| *Working prototype* terhubung basis data; spesifikasi Tabel III-1 (III.2.6) | 6.4; 3 (P-07); 8 |
| Pengujian dan umpan balik; log umpan balik; alur utama per iterasi (III.2.7) | 6.5; 7.4; 10 (templat log) |
| Wawancara minimal 3 gerai, Des 2026 sampai Jan 2027 (III.3.1) | 5.1 P0-03 |
| Observasi 2 sesi, Des minggu 1 sampai 2 (III.3.1, I.1) | 5.1 P0-01 |
| Studi dokumen tambahan (III.3.1) | 5.1 P0-02 |
| Konfirmasi WA atas jawaban informan pendukung (III.3.1) | 5.1 P0-04 |
| Pengolahan data: transkrip, pengodean, triangulasi ≥2 sumber, BPMN, analisis kebutuhan, SRS + *member checking* (III.3.2) | 6.1; 7.1 |
| *Black-box*: 4 teknik, dokumen kasus uji, mayor/minor, regresi, % FR lulus (III.4.1) | 9 |
| UAT: 10 responden 4 peran, purposive, persetujuan dan kode R, skenario + wawancara 5 aspek, ≥80% / semua bila ≤3, tanpa perubahan alur utama, dilaporkan per peran (III.4.2) | 10 |
| Skenario dan pedoman UAT diperiksa pembimbing (III.4.2) | 6.5 (gerbang) |
| Jadwal Tabel III-5, sidang proposal Jan minggu 1, sidang akhir Jun minggu 4 (III.5) | 4 |
| Lampiran A sampai D | 12 R-08 |
| Bab IV sampai VI sesuai Sistematika (I.6) | 12 |
| Manfaat (I.5), ditulis sebagai harapan, tidak diukur | 12 R-06, R-07 |

Semua baris sudah punya bagian tujuan. Janji baru yang muncul dari bimbingan berikutnya ditambahkan ke tabel ini di commit yang sama dengan perubahan rencananya.

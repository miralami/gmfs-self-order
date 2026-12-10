# GMFS Self-Order: Checklist UI/UX Ringkas dan Arah Visual

> **Status 11 Des 2026:** checklist ini ditulis untuk versi *kiosk* tablet dan React. Prinsipnya masih dipakai di prototipe Blade (keranjang per gerai, satu ketukan satu kiriman, status dengan teks dan simbol, keranjang tablet direset), tetapi istilahnya kini mengikuti naskah: pemesanan mandiri, gerai, akses lewat QR meja atau tablet. Butir "Simulasi pembayaran" (PB1, PB13) sudah tidak berlaku karena pembayaran memakai Midtrans *sandbox* dan tunai.

Disusun 5 November 2026 untuk Afif. Menyaring Master checklist (±500 item) dan audit proyek dari sesi lain, dengan konteks dari KONTEKS-PROYEK.

## 1. Dasar dan asumsi

- **Perangkat pelanggan:** tablet kiosk bersama di lokasi (ruang terbuka). Cakupan penelitian tetap sistemnya saja, jadi hardware, glare dan jangkauan tubuh menjadi rekomendasi pemasangan, bukan hasil uji.
- **Status kode:** frontend baru scaffold (0 halaman per 4 Nov). Dokumen ini dipakai sebagai brief saat membangun, lalu sebagai instrumen review heuristik.
- **Mockup dan info GMFS belum saya terima.** Arah visual di bagian 5 adalah hipotesis dari konteks proyek. Begitu bahan itu masuk, saya cocokkan dan audit.
- ID dalam kurung (mis. 1.1.1, 18.2.4, G3.2) merujuk ke Master checklist dan audit proyek. Tag P0/P1/P2 dipertahankan.

## 2. Hasil penyaringan

| Kategori | Isi |
| --- | --- |
| Dipertahankan (61 item) | Semua yang bisa dibangun dan diperiksa di browser tablet: cart lintas stan, pembayaran mock, status ambil, target sentuh, teks, kontras, sesi bersama, bahasa, dua dashboard, disiplin klaim |
| Jadi catatan limitasi | Reach dan tinggi pemasangan, glare, panas, hujan, parallax, kiosk mode, QRIS nyata, auto-refresh versus push |
| Dibuang dari audit | Bagian 11 (hardware), 13 (higiene), 12 (prosedur staf), speech/Braille/tombol taktil/headset (2.2), card reader/PIN/printer struk (9), lockdown dan pentest (10.3), monitoring dan update (14.2 sampai 14.3), multi-bahasa (5.2) |

Satu paragraf “rekomendasi penempatan dan perangkat” di naskah sudah cukup untuk semua yang dibuang atau diturunkan.

## 3. Diagnosis: kenapa checklist lama belum cukup

Master checklist kuat di **akurasi dan kepatuhan**, tapi tidak menjawab seperti apa UI-nya harus terlihat dan terasa. Tidak ada item soal identitas visual, peran tipografi, atau cara menghindari tampilan template generik. Padahal proyek ini **tanpa foto produk** (PRD §13), sehingga seluruh kesan visual harus datang dari tipografi, hierarki, dan identitas stan. Di titik itulah risiko “AI slop” paling tinggi: katalog teks tanpa foto yang diberi kartu seragam dan gradient akan tampak seperti ribuan UI lain.

## 4. Lima prinsip desain untuk kasus ini

1. **Satu keranjang, banyak stan harus terlihat, bukan dijelaskan.** Inilah kebaruan proyek. Pembagian per stan harus tampak secara spasial di keranjang dan setelah bayar.
2. **Tanpa foto, tipografi bekerja keras.** Nama stan, nama menu dan harga adalah “gambar” Anda.
3. **Dua ruang, satu sistem.** Kiosk pelanggan: besar, hangat, satu tugas per layar. Dashboard tenant dan operator: alat kerja, tenang, informatif. Token desain sama, kepadatan berbeda.
4. **Rancang untuk kondisi terburuk.** Pengguna berdiri, terik, ada antrean di belakang, tangan mungkin basah atau berminyak.
5. **Setiap layar menjawab satu pertanyaan:** “apa yang harus saya lakukan sekarang?”

## 5. Checklist ringkas (61 item)

Kolom bukti: **Ukur** (penggaris/alat di tablet), **Kode** (inspeksi kode), **UAT** (observasi), **Layar** (inspeksi tampilan).

### KR. Satu keranjang, banyak stan

- [ ] **KR1** \[P0\] Keranjang dikelompokkan per stan: nama stan, subtotal stan, satu grand total (18.1.1, G1.1). Layar.
- [ ] **KR2** \[P0\] Sebelum bayar ada satu kalimat: “Anda akan mengambil dari N stan” beserta daftar stan (18.1.2, G2.1). Layar.
- [ ] **KR3** \[P1\] Satu penanda stan yang konsisten (nomor, nama, monogram atau tanda; bukan warna saja) dari katalog sampai tiket ambil (18.1.3). Layar.
- [ ] **KR4** \[P1\] 13 stan dapat ditemukan dalam dua sentuhan atau kurang dari layar awal, lewat pengelompokan atau grid besar; waktu temuan diamati di UAT (G1.2, 18.1.8, 3.1.1). UAT.
- [ ] **KR5** \[P1\] Menambah item dari stan lain cukup ditandai di area keranjang, tanpa dialog penghalang (18.1.4). Layar.
- [ ] **KR6** \[P1\] Total hanya dari server quote. Saat memuat tampil keadaan sibuk; saat gagal tampil error dengan Coba lagi dan checkout diblok, tidak pernah angka basi (18.1.6, G1.5). Kode.
- [ ] **KR7** \[P1\] Setiap kartu produk dan baris keranjang memuat nama stan (G1.4). Layar.
- [ ] **KR8** \[P1\] Kartu tanpa foto tidak tampak rusak: nama, harga, deskripsi pendek, hierarki jelas (18.1.9, G1.7). Layar.
- [ ] **KR9** \[P1\] Keranjang kosong menjelaskan cara kembali ke katalog; menghapus item terakhir sebuah stan menghapus grupnya dengan bersih (18.1.5). Layar.
- [ ] **KR10** \[P1\] Stepper jumlah: tombol plus dan minus minimal 20 mm dengan jarak minimal 6 mm, sehingga ketuk ganda tidak salah sasaran (1.1.14). Ukur.

### PB. Pembayaran (mock) dan status ambil

- [ ] **PB1** \[P0\] Layar bayar berlabel “Simulasi pembayaran”, termasuk di screenshot naskah (18.2.1, G3.1). Layar.
- [ ] **PB2** \[P0\] Status menunggu, berhasil, gagal masing-masing memakai ikon dan teks (18.2.2). Layar.
- [ ] **PB3** \[P0\] Tombol Bayar dan Checkout nonaktif sejak sentuhan pertama; ketuk ganda menghasilkan satu checkout dan satu percobaan bayar (6.3.1, G3.2, 18.2.3). Kode.
- [ ] **PB4** \[P0\] Bayar gagal: alasan dalam bahasa biasa dan tombol Coba lagi yang memakai checkout yang sama, tanpa menampilkan angka internal seperti jumlah percobaan (18.2.4, BR-7). Layar.
- [ ] **PB5** \[P0\] UI tidak pernah menampilkan “berhasil” sebelum server menyatakannya (18.2.9, BR-3). Kode.
- [ ] **PB6** \[P0\] Setelah bayar, tiap pesanan stan tampil sendiri: nama stan, kode ambil, status, lokasi (18.3.1, G2.2). Layar.
- [ ] **PB7** \[P1\] Refresh `/checkout/:id` di setiap status memulihkan tampilan penuh (18.2.5, BB-13). Kode.
- [ ] **PB8** \[P1\] Kode ambil pendek, besar, berbeda antar stan, mudah diucapkan (18.3.3). Layar.
- [ ] **PB9** \[P1\] Kemajuan sebagian terbaca benar: satu stan siap tidak tampil sebagai “pesanan siap” (18.3.5). Layar.
- [ ] **PB10** \[P1\] Tanpa push: tampil “diperbarui pukul …” dan tombol Segarkan; layout tidak bergeser di bawah jari saat data berubah (18.3.2, G2.4). Layar.
- [ ] **PB11** \[P1\] Ada keterangan bahwa tiap stan menyiapkan dengan kecepatan berbeda (G2.5). Layar.
- [ ] **PB12** \[P1\] Tidak ada estimasi waktu rekaan; bila tidak ada data, tulis “tanya ke stan” (18.3.6). Layar.
- [ ] **PB13** \[P1\] Hanya metode bayar yang benar-benar disimulasikan yang tampil, tanpa logo penyedia yang tidak terintegrasi (18.2.10). Layar.
- [ ] **PB14** \[P2\] Keadaan kedaluwarsa dimodelkan di mock sebagai asumsi desain untuk QRIS nanti (18.2.7, G3.4). Kode.

### LY. Layar tablet: target, teks, kontras

- [ ] **LY1** \[P0\] Kontrol utama minimal 20 mm di tablet uji, diukur dengan penggaris; 30 mm bila pengguna lansia atau motorik terbatas (1.1.1, D1). Ukur.
- [ ] **LY2** \[P1\] Tidak ada kontrol di bawah 10 mm; kontrol sekunder minimal 15 mm (1.1.2). Ukur.
- [ ] **LY3** \[P1\] Jarak antar target minimal 3 sampai 6 mm dan area sentuh minimal sebesar tombol yang terlihat (1.1.6, 1.1.7). Ukur.
- [ ] **LY4** \[P0\] Tidak bergantung pada scrollbar bawaan browser; ada tombol halaman besar dan swipe bukan satu-satunya cara (1.1.13). Layar.
- [ ] **LY5** \[P0\] Kontras teks badan 7:1, dihitung per pasangan warna (4.1.1, D2). Ukur.
- [ ] **LY6** \[P1\] Teks badan 20 pt atau lebih (tinggi huruf kapital sekitar 4,8 mm), judul 28 pt atau lebih, diukur di layar asli (4.3.1, 4.3.2, D3). Ukur.
- [ ] **LY7** \[P1\] Makna tidak hanya lewat warna; simulasi buta warna dijalankan pada keranjang, status dan bayar (4.2.1, D4). Ukur.
- [ ] **LY8** \[P1\] Tidak ada yang bergantung pada hover; setiap kontrol punya label teks (D5). Layar.
- [ ] **LY9** \[P2\] Gerak minimal dan fungsional, mengikuti reduced-motion, tidak ada yang berkedip (4.7, D7). Kode.
- [ ] **LY10** \[P1\] Tombol Kembali aman: tidak menghapus keranjang dan tidak membuat checkout kedua (7.3.1, 18.2.8). Kode.

### SS. Perangkat bersama dan sesi

- [ ] **SS1** \[P0\] Keranjang dan ID checkout dihapus setelah selesai, saat “Pesanan baru”, dan setelah reset inaktivitas; diuji di satu browser (18.6.1, G4.1). Kode.
- [ ] **SS2** \[P0\] ID checkout tidak berurutan (UUID atau ULID) dan respons tanpa data pribadi; tulis sebagai keputusan desain, bukan jaminan keamanan (18.6.2, G4.2). Kode.
- [ ] **SS3** \[P1\] Peringatan inaktivitas minimal 20 detik dengan tombol “Saya butuh waktu”; tidak berjalan saat menunggu pembayaran (7.4.1, 18.6.5, D8). Kode.
- [ ] **SS4** \[P1\] Tombol Back dan riwayat browser tidak memunculkan pesanan sebelumnya setelah reset (18.6.3). Kode.
- [ ] **SS5** \[P1\] Halaman pelanggan tidak menautkan ke `/tenant` atau `/operator`; kedua halaman itu butuh login dengan logout terlihat (G4.4). Kode.

### BH. Bahasa dan konten

- [ ] **BH1** \[P1\] Satu istilah untuk satu hal (Keranjang, Bayar, Pesanan, Stan), selaras dengan papan di lokasi (18.8.1). Layar.
- [ ] **BH2** \[P1\] Pesan error menyebut apa yang terjadi dan apa yang bisa dilakukan, dalam bahasa sehari-hari (5.3.1, D9). Layar.
- [ ] **BH3** \[P1\] Rupiah ditulis “Rp 25.000”, tanpa desimal, identik di kiosk, tenant dan operator (18.8.2, G3.5). Layar.
- [ ] **BH4** \[P1\] Jam memakai format 24 jam dengan WIB; tanggal seperti “5 Nov 2026” (18.8.3). Layar.
- [ ] **BH5** \[P1\] Pesan 403 dan 422 tampil jelas dalam kata biasa, bukan layar kosong (G5.1, 18.4.2). Layar.
- [ ] **BH6** \[P2\] Halal, vegetarian atau alergen tidak diimplikasikan bila tidak ada di data (18.8.4). Layar.

### TN. Dashboard tenant

- [ ] **TN1** \[P0\] Hanya pesanan milik sendiri yang tampil, dan nama stan menonjol (18.4.1, G5.1, BB-06, BB-07). Kode.
- [ ] **TN2** \[P0\] Tombol antre persiapan nonaktif sebelum bayar, dengan alasan terlihat sebagai teks karena layar sentuh tidak punya hover (18.4.2, G5.2, BB-03). Layar.
- [ ] **TN3** \[P1\] Kartu pesanan terbaca dari jarak lengan: kode besar, item, catatan, status; aksi minimal 20 mm (18.4.3). Ukur.
- [ ] **TN4** \[P1\] Pesanan baru terlihat tanpa bergantung suara, dan daftar tidak berganti urutan saat jari sedang menjangkau (18.4.4). Layar.
- [ ] **TN5** \[P1\] Tombol ubah status sulit tersentuh tak sengaja, status tidak bisa mundur karena salah sentuh, ada konfirmasi atau undo (18.4.5). Layar.
- [ ] **TN6** \[P1\] Daftar menyegarkan diri dengan keterangan “diperbarui …”; urutan berdasarkan waktu bayar dan dinyatakan (G5.4, G5.6). Layar.
- [ ] **TN7** \[P1\] Login menangani kedaluwarsa dan error dalam kata biasa; logout terlihat (18.4.6). Layar.

### OP. Settlement operator

- [ ] **OP1** \[P0\] Per tenant dan total: bruto, bagian tenant 80 persen, bagian operator 20 persen; tenant ditambah operator sama persis dengan bruto (18.5.1, G6.1, BB-12). Layar.
- [ ] **OP2** \[P0\] Aturan pembulatan dinyatakan sekali di halaman: sisa pembulatan masuk ke operator (18.5.2, BR-14). Layar.
- [ ] **OP3** \[P0\] Angka uang rata kanan dengan angka selebar sama, ada baris total, serta keadaan kosong, memuat dan error (18.5.3, G6.5). Layar.
- [ ] **OP4** \[P1\] Filter tanggal menampilkan rentang, kedua ujung inklusif, zona WIB; kasus dekat tengah malam diuji (18.5.4, G6.2). Kode.
- [ ] **OP5** \[P1\] Catatan kaki menyebut apa yang dihitung (semua pesanan dengan pembayaran terkonfirmasi, termasuk yang sedang disiapkan) dan bahwa halaman ini ringkasan, bukan pembayaran dana (18.5.5, 18.5.6, G6.3). Layar.
- [ ] **OP6** \[P1\] Beberapa hasil settlement dihitung manual dan dicatat sebagai bukti BB-08, BB-11, BB-12 (G6.6). Kode.

### KL. Disiplin klaim

- [ ] **KL1** \[P0\] Tidak ada klaim waktu tunggu berkurang, aman dari serangan, mampu N pengguna, terintegrasi QRIS atau Midtrans, memakai data GMFS asli, atau teruji di kiosk fisik (18.9.1, 18.9.2).
- [ ] **KL2** \[P1\] Setiap hasil checklist diberi label jenis bukti: Ukur, Kode, UAT atau Tidak diuji (18.9.3).
- [ ] **KL3** \[P1\] Istilah pembayaran konsisten antar bab: mock adapter, bukan “gateway nyata” (18.9.5).

## 6. Arah visual anti-slop

### 6.1 Apa yang disebut slop di sini

Slop bukan soal jelek. Slop adalah desain yang bisa dipakai untuk produk apa pun karena tidak lahir dari masalah apa pun. Tanda-tanda yang perlu diwaspadai:

- gradient ungu-biru, glassmorphism, glow dan bayangan lembut di mana-mana
- kartu rounded besar yang seragam dengan bayangan, semuanya rata tengah
- emoji atau ikon bergaya campur sebagai pengganti identitas stan
- satu font default (Inter atau Roboto) untuk semua tingkat hierarki
- badge status pastel dengan titik kecil, tanpa teks yang jelas
- layar sambutan generik dan copy berbahasa Inggris ala marketing (“seamless”, “effortless”)
- bagian tiga kolom berisi ikon, judul dan deskripsi
- mode gelap neon yang tidak diminta siapa pun

### 6.2 Tiga uji cepat untuk setiap layar

1. **Uji ganti nama.** Ganti “GMFS” dengan nama food court lain. Jika tidak ada yang terasa janggal, desainnya belum milik GMFS.
2. **Uji menyipit.** Sipitkan mata atau perkecil screenshot. Tiga hal terbesar harus: pilihan stan atau menu, harga atau total, dan tombol berikutnya. Bukan dekorasi.
3. **Uji pengantre.** Berdiri satu meter dari tablet. Nama stan, total dan tombol utama harus terbaca. Itulah yang dilihat orang di belakang Anda.

### 6.3 Satu ide penanda (signature)

Satu ide kuat lebih berguna daripada sepuluh hiasan. Usulan saya, karena langsung melayani kebaruan proyek:

- **Keranjang sebagai nota.** Setiap stan adalah satu bagian nota dengan garis pemisah putus-putus, nama dan nomor stan di kepala bagian, subtotal di kakinya, lalu satu total besar di bawah. Pengguna melihat pembagian pesanan tanpa membaca penjelasan.
- **Tiket ambil sebagai karcis antrean.** Setelah bayar, tiap stan menjadi satu tiket besar: nomor stan, kode ambil, status. Layar konfirmasi adalah deretan tiket, bukan satu pesan “berhasil”.

Keduanya murni tipografi, garis dan tata letak, jadi tidak butuh foto atau ilustrasi, dan konsisten dengan metafora yang sudah dikenal orang dari warung dan loket.

### 6.4 Tipografi

- Pakai **dua keluarga saja**: satu untuk judul dan nama stan dengan karakter signage (huruf tebal dan agak rapat, seperti papan menu), satu untuk teks yang dirancang demi keterbacaan. Contoh pasangan untuk dicoba: Barlow Condensed atau Archivo (sumbu lebar) untuk judul, dan Atkinson Hyperlegible untuk teks badan. Ini saran awal untuk diuji di tablet, bukan keputusan.
- Harga dan kode ambil adalah elemen terbesar kedua setelah nama stan. Pastikan font punya angka tabular (`font-variant-numeric: tabular-nums`) dan uji sebelum memilih.
- Hierarki lewat ukuran dan bobot, bukan warna. Tentukan skala tipe dalam rem dan kaitkan dengan ukuran fisik hasil ukur (LY6).
- Host font sendiri, jangan bergantung pada CDN, karena tablet di lokasi bisa bermasalah jaringan.

### 6.5 Warna

- Dasar **terang hangat** (putih tulang, teks hampir hitam hangat). Untuk ruang terbuka yang terik, latar terang dengan teks gelap umumnya lebih terbaca; ini heuristik, tulis sebagai rekomendasi, bukan hasil uji. Tidak perlu mode gelap (di luar scope dan menambah beban uji).
- **Satu warna aksen** untuk aksi utama. Ambil dari identitas GMFS yang nyata (tenda, papan, signage) begitu Anda kirim fotonya, bukan dari palet bawaan.
- **Jangan beri 13 stan 13 warna.** Hasilnya ramai dan gagal bagi pengguna buta warna. Identitas stan = nomor + nama + monogram dalam bentuk yang sama (KR3).
- Warna status (menunggu, berhasil, gagal) wajib berpasangan dengan ikon dan teks (PB2). Semua pasangan warna dihitung kontrasnya (LY5), termasuk warna versi “redup” untuk keadaan nonaktif.

### 6.6 Bentuk, jarak, gerak

- Batasi **satu atau dua nilai radius** dan konsisten. Utamakan garis tipis dan pemisah daripada bayangan.
- Skala jarak berbasis 4 px; jarak antar target sentuh mengikuti LY3, bukan selera.
- Gerak hanya untuk memberi tahu sesuatu berubah: item masuk keranjang, status berganti. Durasi pendek, tanpa dekorasi, hormati reduced-motion (LY9). Tidak ada animasi yang mengunci input (6.4).
- Satu keluarga ikon dengan tebal garis seragam, selalu disertai label teks. Tanpa emoji.

### 6.7 Kiosk versus dashboard

|  | Kiosk pelanggan | Tenant | Operator |
| --- | --- | --- | --- |
| Perasaan | Hangat, jelas, cepat | Tenang, siap ditatap sambil bekerja | Rapi, bisa diperiksa |
| Kepadatan | Rendah, satu tugas per layar | Sedang, kartu besar | Tinggi, tabel |
| Elemen utama | Nota dan tiket | Kartu pesanan dengan kode besar | Tabel dengan baris total |
| Aksen | Aksen GMFS | Aksen yang sama, lebih hemat | Hampir netral |

Berbagi token (font, warna, radius, jarak) sudah cukup untuk membuat ketiganya terasa satu sistem tanpa memaksa kepadatan yang sama.

### 6.8 Contoh nada bahasa

- “Anda akan mengambil dari 3 stan.”
- “Ambil di Stan 7. Kode B-24.”
- “Pembayaran belum berhasil. Keranjang Anda masih tersimpan. Coba lagi.”
- “Tanya ke stan untuk perkiraan waktu.” (bukan estimasi rekaan)
- Hindari tanda seru, jargon Inggris dan nada promosi. Kalimat pendek, kata sehari-hari.

### 6.9 Aturan membangun di React dan Tailwind v4 tanpa UI kit

- Tulis **token dulu** (warna, font, radius, jarak, ukuran tipe) lewat `@theme`, sebelum satu halaman pun. Larang nilai sembarang di komponen.
- Tentukan **keadaan semua komponen** sebelum tampilan ideal: default, ditekan, nonaktif, memuat, error, kosong. Sebagian besar temuan checklist ada di keadaan ini.
- Bangun layar mulai dari keadaan sulit (error, kosong, gagal bayar), baru jalur mulus.
- Bila memakai AI untuk menulis UI, **berikan token dan checklist ini sebagai batasan**, jangan minta “buat yang modern”. Perintah samar menghasilkan slop.
- Ambil screenshot tiap keadaan sebagai bukti untuk KL2.

## 7. Cara membuktikan tanpa hardware kiosk

- **Konversi piksel ke milimeter (1.1.4).** Buat halaman uji dengan kotak 100 px, ukur dengan penggaris di tablet, hitung mm per px, lalu tulis angkanya di laporan. Sebagai tebakan awal, 20 mm kira-kira 76 sampai 110 CSS px tergantung tablet, jadi wajib diukur.
- **Kontras:** axe atau Lighthouse plus hitung manual untuk pasangan warna kustom.
- **Buta warna:** simulasi bawaan DevTools pada keranjang, status dan bayar.
- **Teks:** ukur tinggi huruf kapital di layar asli terhadap acuan 4,8 mm.
- Tulis hasilnya sebagai “desain terinformasi oleh kriteria ini; kesesuaian standar tidak dinilai”.

## 8. Urutan kerja

| Fase | Kerjakan dulu |
| --- | --- |
| Sebelum Prototype 1 | Token desain, pilihan font dan uji ukuran piksel ke milimeter di tablet |
| Prototype 1 (kiosk dan checkout) | KR1 sampai KR3, KR6, PB1 sampai PB6, SS1, SS2, LY1, LY5, LY6, LY10 |
| Prototype 2 (dashboard) | TN1 sampai TN5, OP1 sampai OP4, SS5 |
| Prototype 3 (polish dan evaluasi) | Sisa item, uji slop 6.2 pada semua layar, KL1 sampai KL3, bukti per item |

## 9. Yang saya butuhkan berikutnya

- **Mockup Anda** (gambar atau ekspor Figma). Saya audit terhadap 61 item di atas dan tiga uji di 6.2.
- **Info GMFS:** foto papan, tenda atau stan, nama 13 stan (nama saja cukup, dan tetap sesuai batasan bahwa data adalah representatif), serta model dan orientasi tablet yang akan dipakai. Ini menentukan aksen, penanda stan dan konversi px ke mm.
- **Dua kontradiksi dari sesi sebelumnya masih terbuka:** “gateway nyata” pada Batasan 4 versus mock adapter di bagian lain, dan jumlah aspek UAT (5 versus 6). Sebaiknya diselesaikan dengan pembimbing sebelum menulis Bab III.

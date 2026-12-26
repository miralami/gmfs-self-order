# Desain antarmuka: bon rangkap di atas susunan kios

> 26 Des 2026. Bahan Bab IV (rancangan tampilan). Yang diambil dari produk lain adalah **susunan layar dan pola interaksinya**, bukan merek, gambar, atau kodenya. Kerangka tampilan resmi tetap dibuat di Figma sesuai III.2.5.

## 1. Ide pokok

Di GMFS pesanan ditulis di bon kertas (Bab I, Lampiran B No. 4). Di sistem, satu pesanan juga punya beberapa salinan, dan tiap peran memegang warnanya: pelanggan putih, kasir kuning, gerai merah muda, pengelola biru. Panel pesanan pelanggan berbentuk bon yang dikelompokkan per gerai, sehingga pemecahan pesanan terlihat tanpa dijelaskan.

## 2. Pola yang diambil dari kios sungguhan

| Pola | Sumber | Letak di web |
|---|---|---|
| Kategori sebagai tombol besar di atas; ubin menu berisi gambar, nama, dan harga (di web ini ditambah tombol "+" atau "Pilih" di kanan); panel pesanan selalu terlihat di kanan dengan tombol bayar besar di bawahnya | [Square Kiosk](https://squareup.com/help/us/en/article/8540-preview-diner-experience-on-square-kiosk) (animasi di halaman bantuan) | `/menu` |
| Pilihan tambahan sebagai kartu; panel kanan berisi gambar, jumlah, dan tombol "Tambah" beserta harganya | Square Kiosk | `/menu/{product}` |
| Tinjauan pesanan di kiri, total besar di kanan; ikon hapus muncul saat jumlahnya satu | Square Kiosk | `/pesanan/baru` |
| Daftar kelompok menu di sisi kiri dengan penanda yang mengikuti guliran; bilah "View order" beserta total di bawah layar | [Toast Kiosk](https://support.toasttab.com/en/article/Kiosk-Placing-Orders-Making-Payments-and-Tipping) | Daftar 13 gerai dan bilah "Lihat pesanan" |
| Bayar tunai: pelanggan membawa kode ke kasir | Toast Kiosk ("Pay with cash") | `/pesanan/{reference}` |
| Dua pilihan besar untuk satu keputusan | Kios McDonald's, direkonstruksi dalam [arXiv 2603.03218](https://arxiv.org/html/2603.03218v1) (pracetak) | QRIS atau tunai |

Pracetak yang sama mencatat pola yang merugikan pengguna di kios McDonald's: tawaran tambahan berulang, tombol tolak yang menyudutkan, label kelangkaan, dan langkah bayar yang sulit dicapai. Pola itu sengaja tidak dipakai. "Sisa n porsi" hanya tampil bila stok bahannya memang tercatat.

## 3. Yang diambil dari gaya GMFS

Sumbernya tangkapan layar unggahan media sosial GMFS yang diberikan Afif.

- **Merah** untuk aksi utama pelanggan. Di halaman staf tombolnya hitam, karena merah di sana mudah dibaca sebagai "hapus" atau "batal".
- **Garis hitam tebal dan nama yang ditumpuk empat baris**, mengikuti gaya logonya, dipakai untuk gambar menu dan kepala halaman. Gambar logonya sendiri tidak dipakai; perlu izin dan berkas asli dari pengelola.
- Tidak diambil: gaya poster promo (banyak warna, efek, dan huruf hias), karena mengganggu keterbacaan menu dan harga.

## 4. Design system

Sumber tunggalnya `backend/public/css/app.css`: bagian token di atas, komponen di bawahnya. Contoh hidup semua token dan komponen ada di `/design-system` (hanya di komputer pengembangan).

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `--text-3xl` sampai `--text-sm` | 6 ukuran; badan 18 px, terkecil 16 px | Semua teks. `--text-mark` hanya untuk tulisan logo |
| `--space-1` sampai `--space-7` | 4, 8, 12, 16, 24, 32, 48 px | Semua jarak |
| `--radius-sm`, `--radius`, `--radius-full` | 6 px, 10 px, bulat penuh | Tombol dan isian; kartu; penanda jumlah |
| `--tap`, `--tap-lg` | 48 px, 64 px | Tinggi minimum yang disentuh; tombol utama |
| `--brand` | Merah GMFS; hitam di halaman staf | Satu aksi utama per bagian |
| `--copy` | Putih, kuning, merah muda, biru | Warna salinan bon per peran |
| `--ok`, `--warn`, `--err`, `--info` | Pasangan latar dan tinta | Status, selalu bersama teks |

Aturan:
1. Nilai warna, ukuran huruf, dan jarak hanya ditulis di bagian token. Tidak ada `style="..."` di Blade.
2. Teks minimal 16 px dan kontras minimal 4,5:1, dengan pengunjung yang lebih tua dan layar luar ruang sebagai patokan.
3. Nama ditulis lengkap. Inisial gerai (mis. "BU") pernah dicoba dan dibuang karena sulit dikenali sekilas.
4. Semua halaman memakai `layouts/app`, `layouts/staf`, atau `errors/layout`.

5. Aksi utama selalu di dasar layar pada ponsel dan kios tegak (`.action-bar`, `.order-actions`, `.cart-bar`), supaya terjangkau ibu jari dan pengguna kursi roda. Di layar mendatar aksinya di kolom kanan.
6. Tindakan yang tidak bisa ditarik ditanyakan dulu di kotak milik aplikasi, dengan tombol yang menyebut tindakannya, mis. "Ya, sudah terima Rp 20.000".
7. Pesan galat ada tepat di bawah isiannya, dan isian pertama yang salah langsung disorot.

Aturan ini dijaga `tests/Unit/DesignSystemTest.php`, sehingga halaman baru yang menyimpang membuat tes gagal.

**Memilih gerai.** Di ponsel dan tablet ada tombol besar yang menampilkan nama gerai yang sedang dilihat dan tulisan "Pilih gerai". Tombol itu membuka daftar kartu berisi nama gerai dan contoh menunya. Kolom cari di bawahnya menyaring menu dan gerai sambil mengetik. Di layar lebar daftarnya selalu terlihat di kiri. Tidak ada halaman profil terpisah: judul tiap gerai di menu sudah memuat nama, jumlah menu, dan harga mulai, dan pelanggan tetap bisa menggulir ke gerai lain tanpa kehilangan keranjang.

## 5. Gerak

Gagasannya: **satu bon, lalu terpisah menjadi beberapa lembar.** Hanya ada satu momen yang sengaja ditonjolkan, yaitu saat pesanan lunas. Cap "LUNAS" turun ke bon, lalu bon terpisah menjadi satu lembar per gerai. Gerak itu memperlihatkan inti sistem: satu kali bayar, pesanan diteruskan ke tiap gerai. Sisanya pendek dan hanya menjelaskan apa yang berubah.

| Kejadian | Gerak | Lama |
|---|---|---|
| Tombol, ubin, dan kartu disentuh | Mengecil 2% | 140 ms |
| Menu ditambah atau dihapus | Kertas bon memanjang atau memendek, baris baru muncul, sisanya bergeser | 280 ms |
| Jumlah dan total berubah | Angka jumlah membesar sebentar; total berjalan ke nilai baru | 240 dan 320 ms |
| Bon panjang | Daftarnya bergulir ke baris yang berubah | Bawaan browser |
| Lembar gerai atau pesanan dibuka dan ditutup (ponsel, tablet) | Bergeser utuh dari bawah, menutup lebih cepat | 360 dan 240 ms |
| Lompat ke gerai (layar lebar) | Menggulir halus | Bawaan browser |
| Pindah halaman | Halaman lama memudar, yang baru naik sedikit, kepala halaman diam | 240 ms |
| Pesanan baru masuk di kasir atau gerai | Kartunya muncul halus, kartu lain bergeser | 240 sampai 280 ms |
| **Lunas** | Cap turun, bon terpisah per gerai | 480 ms, jeda 50 ms per lembar |

Aturan: tanpa pantulan, tanpa animasi yang berjalan terus, dan tidak ada yang harus ditunggu sebelum bisa mengetuk lagi. Durasi dan lengkungnya ada di token `--dur-fast`, `--dur`, `--dur-slow`, dan `--ease`.

Bila perangkat meminta gerak dikurangi (`prefers-reduced-motion`, mis. "Animation effects" di Windows dimatikan), pergeseran dan angka berjalan dimatikan dan hanya tersisa pudar singkat. **Perangkat untuk demo atau kios perlu menyalakan pengaturan itu** supaya geraknya terlihat.

Tekniknya bawaan browser: CSS, Web Animations API, dan View Transitions. Browser yang belum mendukung View Transitions berpindah halaman seperti biasa.

**Layar besar.** Kios tegak memakai susunan ponsel yang diperbesar (bilah pesanan di bawah, menu dua kolom); kolom bon di kanan hanya untuk layar mendatar. Semua ukuran ditulis dalam rem, jadi tampilan membesar 120% mulai lebar 1700 px atau layar tegak 1080 x 1920, dan 175% mulai 2500 px.

## 6. Batas

- Foto menu diunggah gerai (fitur tambahan DM-18). Menu tanpa foto memakai gambar garis yang dipilih dari nama menu (`App\Support\MenuPicture`), hanya sebagai hiasan.
- Tetap Blade dan satu berkas CSS. `public/js/app.js` (tanpa kerangka kerja) memperbarui keranjang dan halaman status tanpa memuat ulang layar; skrip kecil lain hanya untuk papan angka, penanda gerai, tampilan harga, dan pengecilan foto; harga dan stok selalu dihitung ulang di server. Tanpa JavaScript, memesan tetap bisa.
- Kritik dari penguji AI dan tindak lanjutnya ada di `docs/UJI-BUTA-UI.md`. Kesesuaian dengan kebutuhan pengguna baru dinilai lewat UAT.

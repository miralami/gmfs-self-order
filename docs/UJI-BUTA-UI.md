# Uji buta tampilan oleh penguji AI

> 26 Des 2026. **Ini bukan UAT dan bukan data penelitian.** Pengujinya model AI (Claude Sonnet), bukan pelanggan, kasir, penyewa gerai, atau pengelola GMFS. Hasilnya hanya dipakai untuk menemukan cacat sebelum prototipe ditunjukkan ke orang. Skor di bawah tidak boleh dikutip sebagai bukti kemudahan pakai di Bab IV.

## Cara

- Empat penguji per putaran: pelanggan di ponsel, pelanggan di layar besar, kasir dan gerai, pengelola. Putaran kedua memakai penguji baru yang tidak tahu putaran pertama.
- Buta: mereka tidak boleh membaca kode atau dokumen, dan tidak diberi tahu alasan desainnya. Mereka memakai peramban sungguhan (Edge tanpa jendela) lewat tangkapan layar dan ketukan.
- Tiap penguji punya server dan basis data contoh sendiri. QRIS tidak tersambung karena kunci *sandbox* kosong.
- Setiap kritik dicek ulang ke layar dan kode sebelum diterima.

## Skor (0 sampai 10, menurut penguji)

| Penguji | Aspek | Putaran 1 | Putaran 2 |
|---|---|---|---|
| Pelanggan, ponsel | kesan pertama / rupa / mudah / kata / galat | 6 / 6 / 5 / 7 / 3 | 7 / 6 / 6 / 7 / 5 |
| Pelanggan, layar besar | kesan pertama / rupa / mudah / kata / layar besar | 5 / 5 / 5 / 6 / 3 | 6 / 5 / 5 / 7 / 4 |
| Kasir dan gerai | kesan pertama / rupa / cepat / kata / isian | 6 / 6 / 4 / 6 / 4 | 7 / 6 / 6 / 6 / 4 |
| Pengelola | kesan pertama / rupa / percaya angka / kata / isian | 6 / 5 / 4 / 6 / 3 | 7 / 6,5 / 7 / 6 / 4 |

Skor putaran 2 diberikan **sebelum** temuan putaran 2 diperbaiki; tidak ada putaran ketiga. Dua penguji putaran 2 (layar besar, kasir dan gerai) terhenti di tengah jalan, jadi laporannya tidak lengkap: ukuran 1366 dan navigasi papan ketik untuk pelanggan tidak sempat dicoba.

## Temuan yang diperbaiki

| Temuan | Perbaikan |
|---|---|
| Keranjang terbawa ke pelanggan berikutnya di layar yang sama | "Mulai pesan" selalu mulai kosong; meja berbeda ditanya dulu; tombol "Selesai"; layar yang ditinggal kembali ke awal |
| QRIS gagal menampilkan perintah teknis dan buntu | Pesan biasa, dan pesanan yang sama bisa dibayar tunai (DM-24) |
| "Buat pesanan" mati bila ditekan sebelum memilih cara bayar (cacat baru dari putaran 1) | Tombol hanya dimatikan bila formulirnya benar-benar terkirim |
| Satu ketukan di kartu bayar langsung membuat pesanan | Pilih dulu, lalu "Buat pesanan"; pilihannya menempel di dasar layar |
| Menu tidak punya tanda tambah, pencarian, dan daftarnya panjang | Tombol "+" atau "Pilih", kolom cari, ubin lebih pendek |
| Penanda gerai salah | Dihitung dari bagian tepat di bawah bilah atas |
| Kios tegak: menu satu kolom, aksi di luar jangkauan kursi roda | Dua kolom, dan semua aksi di dasar layar |
| Pesanan melebihi stok menjadi "Rp 0" dan perlu 20 ketukan untuk memperbaiki | Jumlah berhenti di sisa stok, dengan alasannya |
| Kasir mencari "9" mendapat meja 23 | Angka hanya cocok dengan nomor meja |
| Pencarian kasir tidak menjelaskan pesanan yang sudah lunas atau lewat batas | Status dan jamnya disebut |
| Daftar kasir hanya muat 3 pesanan | Satu baris per pesanan, yang paling cepat habis di atas, sisa 5 menit ditandai |
| Harga Rp 0 dan resep tanpa jumlah tersimpan diam-diam | Ditolak dengan alasan di kolomnya |
| Masuk setelah peran lain keluar berakhir di halaman 403 | Selalu ke halaman perannya sendiri |
| Angka bagi hasil tidak bisa ditelusuri | Rincian per gerai dan per pesanan yang jumlahnya sama dengan rekap (DM-23) |
| Tanggal terbalik atau kosong diganti tanpa pemberitahuan; periode berjalan tampak final | Diberi tahu di layar |
| Kolom isian 26 piksel, menu ponsel terpotong, tabel sempit di 1920 | Susunan daftar, menu lipat, dan lebar kolom baru |
| Kategori yang dipakai 23 menu terhapus sekali tekan | Harus memilih kategori pengganti |
| Kotak konfirmasi bawaan peramban | Kotak sendiri dengan tombol yang menyebut tindakannya |

## Kritik yang tidak diikuti

| Kritik | Alasan |
|---|---|
| Tidak ada foto makanan, gambar garis berulang | Perlu foto asli dari gerai (DM-18). Gambarnya dibuat lebih beragam, tetapi itu bukan pengganti foto |
| Tidak ada status "siap" atau "selesai" di gerai | Sengaja berhenti di "masuk antrean persiapan" (PRD bagian 5) |
| Tidak ada pembatalan konfirmasi kasir dan pencatatan uang sudah disalurkan | Status lunas final, dan penyaluran dana di luar sistem; yang diperbaiki hanya penjelasannya |
| Tanda "fitur tambahan, di luar naskah" mengganggu | Aturan Afif; diperkecil menjadi bintang, dan dimatikan saat UAT (`MARK_ADDITIONAL_FEATURES=false`) |
| Pelanggan tidak bisa membatalkan pesanan yang belum dibayar | Perlu keputusan; dicatat di `docs/BACKLOG.md`. Sekarang pesanan gugur sendiri setelah batas waktu |
| Perbandingan antarperiode, hitungan uang kembalian, bunyi di semua halaman gerai | Di luar cakupan; dicatat di `docs/BACKLOG.md` |

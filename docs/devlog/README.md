# Log pengembangan (PPR-04)

Log ini mencatat proses pengembangan untuk *paper* konferensi (jalur bebas sidang). Isinya tidak dipakai di naskah TA (keputusan 4 Des 2026, P-01 masih terbuka). Protokolnya mengikuti `TUGAS AKHIR/50_PAPER-KONFERENSI/01_Peta-Framing.md` bagian 1 dan `docs/PLAN.md` bagian 11.

## Aturan

1. **Satu tugas = satu commit.** Pesan commit diawali ID tugas dari `docs/PLAN.md` (mis. `I1-10 kasir: konfirmasi tunai`).
2. **Log prompt.** Setiap sesi dengan asisten koding dicatat di `sesi-YYYY-MM-DD.md`, berisi tanggal, alat dan model (nama + versi), artefak yang dirujuk, isi prompt pengguna apa adanya, dan jenisnya:
   - `awal`: perintah pertama untuk suatu tugas;
   - `koreksi`: perintah perbaikan, dengan pemicunya `sintaks/konfigurasi`, `logika bisnis`, `keamanan/standar`, atau `tampilan`.
3. **Edit manual** (kode yang diketik sendiri, bukan oleh asisten) dibuat sebagai commit terpisah berawalan `manual:` beserta alasannya.
4. **Ukur per commit.** Jalankan `bash scripts/devlog-measure.sh <ID>` dari akar repo sebelum commit. Keluarannya tersimpan di `docs/devlog/runs/<ID>.txt` dan ikut di-commit.
5. **Pelanggaran aturan bisnis (versi ringan G1).** Setiap kali sistem tidak sesuai aturan bisnis, catat di tabel "Aturan bisnis yang meleset" pada log sesi: aturan mana, bagaimana ketahuannya, dan berapa prompt sampai benar.
6. **Versi dikunci** di tabel di bawah. Tambah baris baru setiap kali ada versi yang berubah.

## Versi

| Tanggal | PHP | Laravel | Composer | Node | Asisten koding | Model | Analisis statis |
|---|---|---|---|---|---|---|---|
| 2026-12-11 | 8.5.9 | 13.36.0 | 2.10.2 | 24.18.0 | Claude Code (aplikasi desktop) | Claude Opus 5.5 (`claude-opus-5-5`) | Belum ada (hanya Pint). Larastan dan Semgrep belum dipasang |

## Data sebelum log ini

Commit 14 Okt sampai 1 Nov 2026 (React + API) dibuat sebelum protokol berjalan, sehingga prompt pembangunannya tidak tercatat. `docs/AI_LOG.md` hanya memuat 3 entri tugas. Data itu dipakai sebagai pilot atau iterasi 0, bukan sebagai log lengkap.

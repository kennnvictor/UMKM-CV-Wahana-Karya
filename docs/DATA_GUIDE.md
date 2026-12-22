# Panduan Data dan Analytics Catalog IQ

Dokumen ini menjelaskan provenance, semantik, dan pemisahan data yang digunakan Catalog IQ. Workbook dan JSON prepared adalah file privat; jangan menyalin raw rows, kontak, nama penerima, alamat, nomor telepon, atau referensi dokumen transaksi ke source repository atau contoh publik.

## Product Master V8

Product Master V8 adalah sumber canonical katalog yang digunakan untuk sinkronisasi product code. Snapshot integrasi yang disetujui berisi 11 produk tersimpan: 8 eligible/public dan 3 non-public.

| Availability | Jumlah | Makna |
|---|---:|---|
| `listed` | 3 | Tayang dan eligible katalog publik |
| `on_request` | 5 | Bisa diajukan; tampil dengan konfirmasi PIC |
| `discontinued` | 2 | Tidak dipresentasikan sebagai tersedia normal; non-public |
| `not_sold` | 1 | Tidak dijual; non-public |

Jangan menyamakan tiga konsep berikut:

- **Listing status** (`listing_status`) adalah status yang berasal dari etalase/sumber.
- **Availability status** (`availability_status`) adalah aturan bisnis tersendiri: `listed`, `on_request`, `discontinued`, `not_sold`, atau `needs_review`.
- **Stock** adalah nilai stok tercatat, bisa `null` bila tidak diketahui. Stok bukan jaminan produk dapat dibeli atau tersedia saat ini.

Public scope menampilkan `listed` dan `on_request` jika produk aktif; produk on-request memerlukan konfirmasi. Produk discontinued/not-sold/needs-review tidak boleh dipublikasikan. Jangan memperbarui katalog V8 dari workbook analytics.

## Export analytics final v2

Sumber final: `Catalog_IQ_Export_Backend_UTC_v2.xlsx`, di path privat `backend/storage/app/private/analytics/`. SHA-256 yang diverifikasi saat persiapan: `f018083832dcc063f6984e2ee953e70a691f76e22ad453b3a31be2b6a78bdded`. Sheet yang digunakan oleh converter:

- `orders_real_utc`: 2 actual orders.
- `orders_simulasi_utc`: 40 simulated orders.
- `search_log_simulasi_utc`: 50 simulated searches.

Sheet `product_master` pada workbook analytics bukan sumber katalog dan tidak diimpor. Workbook ini tidak boleh mengganti Product Master V8.

Dataset yang telah dipersiapkan secara lokal menghasilkan private JSON `prepared-v2/orders.json` dan `prepared-v2/search_logs.json`. Output tersebut di-ignore Git dan tidak boleh dimasukkan ke source archive.

## Rekonsiliasi transaksi

Nilai di bawah adalah nilai historis sumber; `harga_produk` merupakan subtotal keseluruhan baris/order sesuai dataset, bukan harga per unit. Importer tidak mengalikan ulang dengan kuantitas.

| Sumber | Orders | Quantity | Subtotal | Ongkir | PPN | Total |
|---|---:|---:|---:|---:|---:|---:|
| Actual | 2 | 3 | Rp49.140.000 | Rp0 | Rp5.405.400 | Rp54.545.400 |
| Simulated | 40 | 123 | Rp2.248.681.601 | Rp3.550.000 | Rp269.841.793 | Rp2.522.073.394 |

Order actual memakai PPN 11%; simulasi 12%. Validasi memeriksa PPN terhadap subtotal menggunakan pembulatan half-up serta `total_harga = subtotal + ongkir + PPN`. Harga tidak dihitung ulang dari harga katalog sekarang. Order value adalah nilai historis order, bukan revenue yang diakui atau bukti order selesai.

Product reference `confirmed` dinormalisasi ke enum importer `matched`, dan makna sumber disimpan di output prepared sebagai `product_match_status_source`. `tentative` dan `unmatched` tetap demikian dan tidak memperoleh product foreign key. Referensi historis ke produk non-public tetap boleh sebagai kode sumber; status publik katalog tidak berubah.

Informasi PII dan kolom yang tidak diperlukan analytics tidak dimasukkan ke JSON prepared. Dataset provenance memuat dataset ID, nama file, fingerprint sumber, versi, dan fingerprint file prepared saat import.

## Search logs

50 baris sumber semuanya simulasi. `data_source=simulasi` dinormalisasi menjadi source canonical `simulated`; runtime `search_logs` tetap hanya untuk aktivitas pencarian aplikasi aktual. Simulasi disimpan terpisah pada `simulated_search_logs` dan tidak boleh dijumlahkan sebagai traffic website aktual.

`results_count` workbook bukan nilai final. Importer memanggil `ProductCatalogService` dan menghitung ulang hasil dengan public product scope. Baseline validasi Phase 06A dan dry-run catalog lokal v2: 12 pencarian mendapat hasil, 38 tidak mendapat hasil, 26 total kecocokan, success rate 24%, zero-result rate 76%, dan rata-rata 0,52 hasil per pencarian. Hasil menggambarkan katalog pada waktu validasi, bukan katalog historis pada tanggal simulasi.

`converted_to_inquiry` tetap `null`. Tidak ada bukti inquiry atau conversion yang dapat digunakan. Nilai metrik unsupported harus `null`/unavailable; jangan tampilkan seolah conversion rate adalah 0%.

## Waktu dan tanggal

Kontrak export final telah distandardisasi:

| Kolom sumber | Provenance timezone | Arti data export |
|---|---|---|
| `tanggal_pesanan_utc` | WITA (UTC+8) sumber | Timestamp UTC ISO-8601 |
| `estimasi_tiba_utc` | WITA (UTC+8) sumber | Timestamp UTC ISO-8601 |
| `timestamp_utc` | WIB (UTC+7) sumber | Timestamp UTC ISO-8601 |
| `mulai_dikirim_date` | Date-only | `YYYY-MM-DD` tanpa jam/offset |
| `permintaan_tiba_date` | Date-only | `YYYY-MM-DD` tanpa jam/offset |

Field `_utc` sudah UTC dan tidak dikonversi ulang. Field `_date` tetap tanggal kalender, tanpa penambahan jam atau offset. Backend menyimpan timestamp canonical dalam UTC; analytics membentuk periode kalender bisnis di `Asia/Jakarta`.

## Validasi, provenance, dan import ulang

Converter Python offline memakai standard library, membaca hanya tiga worksheet yang disetujui, tidak memerlukan PHP ZIP, dan tidak menulis database. Converter memeriksa fingerprint workbook v2, UTC eksplisit, tanggal ISO, record serta status match. Importer Laravel tetap menjadi otoritas validasi bisnis/persistence.

Importer analytics:

1. Membaca envelope JSON schema v1 beserta dataset ID dan provenance.
2. Validasi seluruh record sebelum persistence, termasuk tax/total, kategori/perangkat/sort, dan timestamp.
3. Menggunakan source identity stabil untuk idempotensi (`source_type` + order ID; dataset ID + search ID).
4. Menjalankan persistence dalam transaksi hanya dengan `--execute`.
5. Tidak menghapus record yang tidak ada di revision baru.

Filename atau fingerprint baru tidak seharusnya menciptakan duplikat jika dataset ID dan source identities tetap stabil. Simpan fingerprint untuk audit revision. Jalankan dry-run, cocokkan total dan error, lalu dapatkan approval sebelum eksekusi. Perintah operasional ada di [README backend](../backend/README.md).

## Sumber metrics pada API

- `search_analytics.actual` berasal dari runtime `search_logs`.
- `search_analytics.simulated` berasal dari imported `simulated_search_logs`.
- `transaction_analytics.actual` dan `.simulated` dikelompokkan berdasarkan `source_type`.
- Catalog counts memakai database katalog dan public scope sesuai nama metric.
- Rate pencarian tidak terdefinisi saat denominator nol, sehingga `null`; array tanpa record adalah `[]`.
- Inquiry, chatbot sessions, dan conversion belum memiliki sumber supporting yang diimplementasikan; nilai tidak boleh dibuat-buat.

Status import ke production perlu diverifikasi langsung oleh operator pada environment tersebut. Keberadaan workbook atau output prepared tidak membuktikan data sudah diimpor.

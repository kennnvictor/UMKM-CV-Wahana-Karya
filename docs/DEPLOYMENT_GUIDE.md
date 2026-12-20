# Panduan Deployment Catalog IQ

Dokumen ini menjelaskan konfigurasi dan operasi service yang terpisah. Repository tidak memuat konfigurasi Railway/Vercel yang dapat mengubah deployment. URL production saat ini:

- Frontend: [https://umkm-cv-wahana-karya.vercel.app](https://umkm-cv-wahana-karya.vercel.app)
- Laravel API: [https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app](https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app)

Menurut laporan pengujian tim, frontend sudah terintegrasi dengan Laravel Railway dan CORS terverifikasi. Login serta analytics API production telah diuji langsung. **Dashboard frontend belum dinyatakan sepenuhnya terverifikasi; final acceptance testing masih diperlukan.** Database production dilaporkan berisi 11 produk (8 publik), 2 pesanan aktual, 40 pesanan simulasi, dan 50 search log simulasi.

## Topologi service

| Komponen | Platform/root | Catatan |
|---|---|---|
| Laravel API | [Railway production](https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app), root directory `/backend` | Laravel 12, PHP 8.3+, listen pada port platform `PORT` |
| MySQL | Railway MySQL | Database terpisah/persisten yang dihubungkan melalui Railway variables |
| FastAPI AI | Railway service terpisah | Source dan Dockerfile berada di repository root; bukan service Laravel |
| React/Vite | [Vercel production](https://umkm-cv-wahana-karya.vercel.app), root repository | Build `npm run build`, output `dist` |

Jangan mengubah root Dockerfile untuk deploy Laravel: file tersebut milik service GenAI. Repository tidak memiliki manifest Railway Laravel atau file konfigurasi Vercel; verifikasi service settings di dashboard platform sebelum perubahan.

## Environment variables Laravel

Set pada Railway service Laravel. Nilai dalam kurung sudut adalah placeholder, bukan nilai yang dapat dipakai langsung.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generated-secret>
APP_URL=<laravel-public-origin>
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=<railway-private-mysql-host>
DB_PORT=<railway-mysql-port>
DB_DATABASE=<database-name>
DB_USERNAME=<database-user>
DB_PASSWORD=<database-password>
DB_TIMEZONE=+00:00
# Alternatif jika platform memberi satu URL koneksi:
# DB_URL=<private-database-url>

CORS_ALLOWED_ORIGINS=<exact-https-vercel-origin>
ANALYTICS_TIMEZONE=Asia/Jakarta

CATALOG_IQ_AI_URL=<fastapi-private-or-public-base-url>
CATALOG_IQ_AI_KEY=<shared-server-secret>
CATALOG_IQ_AI_TIMEOUT=90
CATALOG_IQ_AI_CONNECT_TIMEOUT=5
CATALOG_IQ_CHATBOT_RATE_LIMIT=10
SANCTUM_TOKEN_EXPIRATION=480
CATALOG_IQ_LOGIN_RATE_LIMIT=5
CATALOG_IQ_LOGIN_IP_RATE_LIMIT=30
```

Di Vercel, set `VITE_API_BASE_URL=<laravel-origin>/api` (tanpa `/v1`; client menambahkan `/v1`). Set `VITE_WHATSAPP_PHONE` dan `VITE_WHATSAPP_PIC_NAME` sesuai `.env.example` jika dipakai build frontend. Jangan set AI service key atau Gemini key di Vercel. `APP_KEY` harus dihasilkan aman dan konsisten untuk app; jangan gunakan contoh atau mengganti key aktif sembarangan.

Laravel memakai UTC dan koneksi MySQL `+00:00`. Analytics menerjemahkan rentang kalender bisnis ke `Asia/Jakarta`. CORS harus memuat origin frontend yang tepat, tanpa path dan tanpa wildcard production. Bearer token tetap diperlukan untuk route staf; CORS bukan autentikasi.

## Build dan proses aplikasi

1. Buat Railway service Laravel dari repository yang sama dan pilih root directory `/backend`.
2. Pastikan service memakai PHP 8.3 dan install dependency dengan `composer install --no-dev --optimize-autoloader` (deploy build juga memerlukan langkah Laravel platform yang sesuai).
3. Atur start command service agar binding ke `0.0.0.0:$PORT`. Contoh bila menjalankan server Artisan pada setup capstone: `php artisan serve --host=0.0.0.0 --port=$PORT`. Gunakan process manager/runtime production yang disepakati tim jika sudah dikonfigurasi; jangan mengasumsikan start command di luar konfigurasi Railway aktual.
4. Pastikan `storage/` dan `bootstrap/cache/` writable oleh process. `storage/app/private` tidak boleh disajikan oleh web server.
5. Aktifkan configuration cache hanya setelah env lengkap: `php artisan config:cache`. Setelah perubahan env, rebuild/restart service sesuai prosedur platform.
6. Health check aplikasi: `GET /up` (Laravel) atau `GET /api/v1/health` (API contract).

Frontend Vercel menggunakan root repository, install dependency dari lockfile dan build `npm run build`. API production base URL adalah `https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app/api`; client menambahkan `/v1` untuk endpoint canonical. Origin frontend production untuk CORS adalah `https://umkm-cv-wahana-karya.vercel.app`. Laporan tim menyatakan CORS telah diuji; tetap verifikasi lagi jika domain atau konfigurasi environment berubah.

## Migration production terkontrol

Migration tidak dijalankan otomatis oleh README ini. Sebelum migration:

1. Pastikan branch/commit, target Railway service, dan koneksi DB benar tanpa mencetak kredensial.
2. Pastikan backup/snapshot Railway tersedia dan proses restore diketahui.
3. Review migration pending dan dampaknya pada data.
4. Jalankan secara manual melalui shell/job service yang dituju: `php artisan migrate --force`.
5. Verifikasi `php artisan migrate:status`, health endpoint, dan smoke test katalog/auth/analytics.

Jangan menjalankan `migrate:fresh`, `db:wipe`, atau destructive reset di production. Seeder kategori dan import dataset bukan bagian otomatis deployment.

## Transfer dataset privat dan import

Dataset tidak di-commit dan tidak ikut source archive. Workbook/JSON privat harus diterima dari pemilik data lewat kanal terkontrol. `storage/app/private/` bukan public storage, tetapi filesystem container Railway dapat bersifat ephemeral. Jangan mengandalkan file lokal akan ikut deploy atau tersimpan setelah redeploy.

Jika organisasi menyediakan SSH/SCP endpoint yang authorized, transfer langsung melalui kanal tersebut ke path privat service/volume yang memang mounted:

```powershell
scp "<local-private-file>" "<authorized-host>:<private-upload-path>/"
```

Jika Railway service tidak menyediakan endpoint SCP/volume yang cocok, gunakan mekanisme one-off upload yang disetujui tim/platform ke runtime/volume terproteksi; jangan upload lewat `public/`, URL publik, repository, atau Vercel. Hapus salinan kerja dari runtime setelah kebijakan retensi terpenuhi.

Untuk workbook final v2, converter offline yang ada di `backend/tools/prepare_analytics_workbook.py` memakai Python standard library dan membuat JSON privat. Hasil harus direview fingerprint dan validasi sebelum dikirim ke service. Di backend, selalu dry-run dahulu:

```powershell
php artisan catalog-iq:import-orders storage/app/private/analytics/prepared-v2/orders.json --dry-run
php artisan catalog-iq:import-search-logs storage/app/private/analytics/prepared-v2/search_logs.json --dry-run
```

Bandingkan record valid/invalid, jumlah actual vs simulated, total uang, timestamps, source identity, hasil pencarian public catalog, dan `writes_performed=false`. Eksekusi hanya setelah approval eksplisit:

```powershell
php artisan catalog-iq:import-orders storage/app/private/analytics/prepared-v2/orders.json --execute
php artisan catalog-iq:import-search-logs storage/app/private/analytics/prepared-v2/search_logs.json --execute
```

Import analytics transaksional dan idempotent pada identitas source. Jangan menjalankan opsi `--execute` sebagai bagian build/deploy. Product Master V8 memiliki alur import/publikasi terpisah yang dijelaskan di [README backend](../backend/README.md).

## Smoke test

```powershell
curl.exe -i "https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app/api/v1/health"
curl.exe -i "https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app/api/v1/products"
curl.exe -i "https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app/api/v1/categories"
```

Uji staff analytics dengan token yang diperoleh secara aman dan tidak disimpan dalam command history:

```text
GET <laravel-origin>/api/v1/analytics/summary
Authorization: Bearer <staff-token>
Accept: application/json
```

Jangan memasukkan token asli ke dokumentasi, screenshot, issue, atau log.

## Troubleshooting

| Gejala | Pemeriksaan |
|---|---|
| DB connection error | Pastikan `DB_CONNECTION=mysql`, host/port/database dari Railway, koneksi private network, `DB_TIMEZONE=+00:00`, dan migration status. Jangan mencetak password/URL lengkap. |
| API base URL menghasilkan `/api/api/v1` atau `/api/v1/v1` | Frontend `VITE_API_BASE_URL` harus berakhir di `/api`; service path menambahkan `/v1/...`. Cek Network tab tanpa membagikan token. |
| 401 | Token hilang/kedaluwarsa, login bukan staf, atau header `Authorization: Bearer` tidak ada. Login lagi; jangan menonaktifkan auth. |
| 403 | Role database bukan `staff` atau middleware menolak akses. Minta owner memeriksa role; jangan membuat endpoint analytics publik. |
| 404 | Pastikan path canonical `/api/v1/...`, service root backend benar, dan produk public. Detail produk memakai integer ID. |
| 502 chatbot | Periksa FastAPI service health, private/public URL, key antarservice, dan format upstream; jangan mencetak key. |
| 504 chatbot | Request upstream melewati timeout. Periksa health/latency FastAPI dan log terproteksi; hindari retry otomatis yang menggandakan biaya. |
| CORS browser error | Tambahkan origin HTTPS yang persis ke `CORS_ALLOWED_ORIGINS`, restart/re-cache config; jangan gunakan wildcard sebagai jalan pintas. |

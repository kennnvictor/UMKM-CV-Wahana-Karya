# Catalog IQ Laravel Backend

Laravel 12 API untuk katalog publik, chatbot adapter, autentikasi staf, analytics, dan import dataset yang tervalidasi. Endpoint canonical menggunakan prefix `/api/v1`. Root Dockerfile repository adalah milik FastAPI; service Laravel menggunakan folder `backend/` sebagai root terpisah.

Dokumentasi: [API](../docs/API_DOCUMENTATION.md), [deployment](../docs/DEPLOYMENT_GUIDE.md), dan [data](../docs/DATA_GUIDE.md).

## Prasyarat

- PHP 8.3 atau lebih baru dan Composer.
- MySQL 8 untuk lingkungan integrasi/deployment; SQLite dapat dipakai lokal dan oleh suite test.
- FastAPI URL/key hanya diperlukan untuk chatbot.

## Instalasi lokal

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Isi `.env` lokal. Jangan mengirim nilainya melalui chat atau commit file tersebut. Untuk MySQL, set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan `DB_TIMEZONE=+00:00`. `DB_URL` juga didukung Laravel bila platform menyediakan URL koneksi. Laravel memakai UTC; analytics menghitung periode bisnis dalam `ANALYTICS_TIMEZONE=Asia/Jakarta`.

Set `CORS_ALLOWED_ORIGINS` ke daftar origin frontend yang dipisahkan koma. Lokal default: `http://localhost:5173,http://127.0.0.1:5173`. Untuk AI, set `CATALOG_IQ_AI_URL` ke base URL FastAPI (tanpa `/chat`) dan isi `CATALOG_IQ_AI_KEY` secara rahasia. Key Gemini hanya berada pada service FastAPI.

`.env.example` berisi template. `APP_KEY` dibuat lokal dengan `php artisan key:generate`. Jangan pernah memakai `APP_DEBUG=true` di production.

## Migration dan kategori

Untuk database development yang memang ditujukan bagi instalasi ini:

```powershell
php artisan migrate
php artisan db:seed --class=CatalogCategorySeeder
```

Seeder kategori idempotent, hanya membuat kategori yang belum ada, menjaga kategori lain, dan tidak membuat produk. **Production:** migration hanya melalui prosedur terkontrol, setelah backup dan review migration; gunakan `php artisan migrate --force` dari shell service yang benar. Jangan menggunakan `migrate:fresh` atau `db:wipe` pada database berisi data.

## Akun staf

Tidak ada endpoint registrasi publik. Buat staf secara interaktif pada environment yang benar-benar dimaksud:

```powershell
php artisan catalog-iq:create-staff
```

Command meminta nama, email, dan password secara tersembunyi; password minimal 12 karakter dengan huruf besar/kecil, angka, dan simbol. Jangan membuat akun pada production tanpa persetujuan pemilik dan prosedur pengelolaan akses.

## Product Master V8

File JSONL resmi ditempatkan privat di `storage/app/private/product-master/product_master_v8.jsonl`; file tidak disediakan oleh repository. Mulai dengan preview:

```powershell
php artisan catalog-iq:import-products storage/app/private/product-master/product_master_v8.jsonl --dry-run
```

Tipe kategori `Video Conference` dan `Lensa Kamera` adalah pemetaan compatibility yang eksplisit memerlukan opsi:

```powershell
php artisan catalog-iq:import-products storage/app/private/product-master/product_master_v8.jsonl --dry-run --allow-provisional-category-mappings
```

Setelah dry-run ditinjau, jalankan command yang sama **tanpa** `--dry-run` untuk menulis dalam transaksi. Import beridentitas `product_code`, tidak menghapus produk lain dan menjaga field yang dikelola manual. Importer ini tidak memiliki opsi `--execute`; menghilangkan `--dry-run` berarti eksekusi.

Preview publikasi:

```powershell
php artisan catalog-iq:publish-products --dataset=product_master_v8 --dry-run
```

Sesudah review/approval, jalankan tanpa `--dry-run` untuk mempublikasikan eligible products. Produk `discontinued`, `not_sold`, dan `needs_review` tidak dipublikasikan. Jangan memakai `--deactivate-conflicts` tanpa keputusan eksplisit karena opsi itu dapat menonaktifkan konflik publikasi di dataset terpilih.

## Dataset analytics

Order dan search simulasi memakai JSON schema v1 yang dipersiapkan dari workbook offline. Timestamp canonical harus UTC ISO-8601 dan tanggal bisnis menggunakan date-only `YYYY-MM-DD`. Detail provenance ada di [DATA_GUIDE](../docs/DATA_GUIDE.md).

Preview orders dan search logs:

```powershell
php artisan catalog-iq:import-orders storage/app/private/analytics/prepared-v2/orders.json --dry-run
php artisan catalog-iq:import-search-logs storage/app/private/analytics/prepared-v2/search_logs.json --dry-run
```

Command analytics mewajibkan `--execute` untuk persistence. Setelah file, environment, rekonsiliasi, dan target database ditinjau serta disetujui, jalankan:

```powershell
php artisan catalog-iq:import-orders storage/app/private/analytics/prepared-v2/orders.json --execute
php artisan catalog-iq:import-search-logs storage/app/private/analytics/prepared-v2/search_logs.json --execute
```

Import menggunakan transaksi, identitas source stabil, dan provenance fingerprint. Import search simulasi menulis ke `simulated_search_logs`; ia tidak mengubah `search_logs` runtime. Perubahan filename/fingerprint tidak menggandakan identitas source selama `dataset_id` dan source IDs tetap sama.

## Menjalankan API dan verifikasi

```powershell
php artisan serve --host=127.0.0.1 --port=8000
php artisan test
vendor/bin/pint --test
```

Atau format file yang memang sedang dikerjakan dengan `vendor/bin/pint`. Test suite memakai database test terisolasi; tetap cek konfigurasi test sebelum menjalankan suite di environment khusus.

Health check: `GET http://127.0.0.1:8000/api/v1/health`. Smoke test endpoint lain dan struktur response ada di [API_DOCUMENTATION.md](../docs/API_DOCUMENTATION.md).

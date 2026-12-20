# Catalog IQ — CV Wahana Karya

Catalog IQ adalah katalog pengadaan digital untuk membantu pelanggan menemukan produk komputer dan perlengkapannya, memahami informasi katalog, lalu melanjutkan konsultasi dengan PIC CV Wahana Karya. Dashboard menyediakan ringkasan katalog dan aktivitas pencarian bagi staf yang berwenang.

Proyek ini merupakan capstone ASAH 2026, tim A26-CS258. Implementasi menghubungkan React/Vite, Laravel API, MySQL, dan layanan AI FastAPI berbasis klasifikasi intent serta RAG.

## Fitur utama

- **Katalog digital:** daftar produk publik, pencarian, filter kategori, pengurutan, dan halaman detail.
- **Chatbot AI:** pertanyaan katalog dikirim melalui Laravel ke FastAPI; kredensial AI tetap di server.
- **Dashboard analitik:** endpoint ringkasan dan riwayat pencarian dilindungi autentikasi Sanctum serta role staf.

## Arsitektur

```mermaid
flowchart LR
    Browser[React + Vite<br/>Vercel] -->|HTTPS JSON /api/v1| Laravel[Laravel 12 API<br/>Railway]
    Laravel -->|Eloquent| MySQL[(MySQL<br/>Railway)]
    Laravel -->|POST /chat<br/>X-API-Key server-side| FastAPI[FastAPI + Intent + RAG<br/>Railway]
    FastAPI --> Gemini[Gemini API]
```

React tidak mengakses FastAPI secara langsung. Laravel menangani validasi, katalog, autentikasi staf, analytics, dan adapter chatbot.

## Status deployment

- Frontend production: [umkm-cv-wahana-karya.vercel.app](https://umkm-cv-wahana-karya.vercel.app).
- Laravel API production: [umkm-cv-wahana-karya-production-a0abc861.up.railway.app](https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app).
- Backend terintegrasi dengan Laravel Railway dan CORS telah diverifikasi berdasarkan laporan pengujian tim. Login dan analytics API production juga telah diuji langsung.
- Dashboard frontend belum dinyatakan sepenuhnya terverifikasi; final acceptance testing masih diperlukan.

Database production dilaporkan berisi 11 produk tersimpan (8 publik), 2 pesanan aktual, 40 pesanan simulasi, dan 50 search log simulasi. Angka ini berasal dari status deployment yang diberikan tim dan dapat berubah seiring operasi.

## Struktur repository

```text
.
├── src/                         # React/Vite frontend
├── public/                      # Asset frontend
├── backend/                     # Laravel API, migration, test, tool
├── docs/                        # Panduan API, deploy, data, pengguna
├── main.py, rag_engine.py       # FastAPI/RAG service
├── requirements.txt             # Dependency FastAPI
├── Dockerfile                   # Docker service AI di root
├── README_Gen_AI.md             # Dokumentasi teknis tim GenAI
├── LARAVEL_API_SPEC.md          # Spesifikasi frontend historis
└── package.json                 # React/Vite
```

Data import privat disimpan di `backend/storage/app/private/` dan path tersebut di-ignore Git. Workbook `product_master_v8.xlsx` di root masih terlacak Git dan perlu dipertahankan sampai dependensinya terhadap FastAPI selesai diperiksa. Jangan menaruh file rahasia atau dataset privat di `public/`.

## Prasyarat lokal

- Node.js dan npm sesuai versi project.
- PHP 8.3+, Composer, dan extension Laravel yang dibutuhkan.
- MySQL 8 untuk integrasi lokal penuh; pengujian otomatis menggunakan database terisolasi.
- Akses ke FastAPI hanya diperlukan untuk uji chatbot langsung.

## Quick start

### Laravel API

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Atur koneksi database lokal, CORS, serta konfigurasi AI di `.env` menggunakan [panduan backend](backend/README.md). Untuk database lokal baru, jalankan migration dan kategori:

```powershell
php artisan migrate
php artisan db:seed --class=CatalogCategorySeeder
php artisan serve --host=127.0.0.1 --port=8000
```

### React/Vite

```powershell
cd ..
npm install
Copy-Item .env.example .env
npm run dev
```

Frontend lokal biasanya tersedia di `http://localhost:5173`; Laravel API di `http://127.0.0.1:8000/api/v1`. Sesuaikan `VITE_API_BASE_URL` bila port berbeda. Lihat [deployment guide](docs/DEPLOYMENT_GUIDE.md) untuk konfigurasi hosted.

## Dokumentasi

- [Backend Laravel dan command operasional](backend/README.md)
- [Kontrak API v1](docs/API_DOCUMENTATION.md)
- [Panduan deployment](docs/DEPLOYMENT_GUIDE.md)
- [Panduan dataset dan provenance](docs/DATA_GUIDE.md)
- [Panduan pengguna UMKM](docs/USER_GUIDE.md)
- [Dokumentasi service GenAI](README_Gen_AI.md)
- [Spesifikasi API historis frontend](LARAVEL_API_SPEC.md)

Dokumentasi API di `docs/API_DOCUMENTATION.md` mengikuti route dan kode backend saat ini. Spesifikasi historis dapat berbeda dari implementasi.

## Tim A26-CS258

- Muhammad Arrafi Rakka — Backend Developer.
- Victor Kenji Santoso — Frontend Developer.
- Muhammad Arifin Ilham — Data Science Specialist.
- Najwa Agustin — Data Science Specialist.
- Wina Okta Ramadhani — Next-Gen AI Engineer.
- Aditya Mahyudi Ramadhan — Next-Gen AI Engineer.

## Kontribusi dan keamanan

Jangan commit `.env`, API key, token, private key, database lokal, atau data transaksi/search privat. Gunakan `.env.example` sebagai template placeholder. Jangan menjalankan command import tanpa meninjau dry-run dan target environment terlebih dahulu.

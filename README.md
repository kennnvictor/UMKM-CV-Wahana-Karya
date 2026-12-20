# Catalog IQ — CV Wahana Karya

Catalog IQ adalah katalog pengadaan digital untuk membantu pelanggan menemukan produk komputer dan perlengkapannya, memahami informasi katalog, berkonsultasi dengan chatbot AI, dan menghubungi PIC CV Wahana Karya. Staf yang berwenang dapat menggunakan dashboard analitik.

Proyek capstone ASAH 2026, tim A26-CS258, business partner CV Wahana Karya.

## Fitur

- **Katalog digital responsif:** cari, filter kategori, urutkan, dan buka detail produk publik.
- **Konsultasi pengadaan:** chatbot AI berbasis intent classification dan RAG melalui Laravel; tombol WhatsApp PIC memakai nomor resmi `6282177715665`.
- **Dashboard staf:** login Sanctum dan API analytics terproteksi untuk katalog, pencarian, serta data transaksi actual/simulated. API dan login production sudah diuji; final acceptance testing dashboard frontend masih diperlukan.

## Arsitektur

```mermaid
flowchart LR
    Browser[React + Vite<br/>Vercel] -->|HTTPS JSON /api/v1| Laravel[Laravel 12 API<br/>Railway]
    Laravel -->|Eloquent| MySQL[(MySQL<br/>Railway)]
    Laravel -->|POST /chat<br/>X-API-Key server-side| FastAPI[FastAPI + Intent + RAG<br/>Railway]
    FastAPI --> Gemini[Gemini API]
```

Frontend tidak mengakses FastAPI secara langsung. Laravel menjadi API utama untuk katalog, auth, analytics, dan adapter chatbot.

## Deployment production

- Frontend: [https://umkm-cv-wahana-karya.vercel.app](https://umkm-cv-wahana-karya.vercel.app)
- Laravel API: [https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app](https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app)
- Integrasi frontend–Laravel dan CORS telah diverifikasi berdasarkan laporan tim. Login dan analytics API production telah diuji langsung.
- Database dilaporkan berisi 11 produk tersimpan (8 publik), 2 pesanan aktual, 40 pesanan simulasi, dan 50 search log simulasi.
- Dashboard frontend belum dinyatakan lulus final acceptance testing.

## Struktur repository

```text
.
├── src/                         # React/Vite frontend
├── public/                      # Asset frontend
├── backend/                     # Laravel API, database, tests, tools
├── docs/                        # API, deployment, data, user guide
├── main.py, rag_engine.py       # FastAPI/RAG service
├── requirements.txt             # Dependency FastAPI
├── Dockerfile                   # Docker service GenAI di root
├── product_master_v8.xlsx       # Workbook yang dipakai/dependen oleh service GenAI
├── README_Gen_AI.md             # Dokumentasi teknis GenAI
├── LARAVEL_API_SPEC.md          # Spesifikasi frontend historis
├── package.json                 # React/Vite
└── README.md
```

Laravel deployment memakai `backend/` sebagai root service Railway. Vercel memakai root repository untuk React. Root Dockerfile adalah milik FastAPI. Dataset import privat ditempatkan di `backend/storage/app/private/`; jangan memindahkannya ke `public/` atau memasukkannya ke source archive. Workbook root Product Master dipertahankan karena dependensinya terhadap FastAPI perlu diperiksa sebelum perubahan.

## Prasyarat

- Node.js dan npm sesuai lockfile.
- PHP 8.3+ dan Composer.
- MySQL 8 untuk integrasi lokal penuh; test suite backend menggunakan database terisolasi.
- FastAPI URL/key untuk pengujian chatbot langsung. Secret tidak diperlukan oleh browser.

## Quick start lokal

### Backend Laravel

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Atur `.env` lokal untuk database development, CORS, timezone, dan FastAPI sesuai [panduan backend](backend/README.md). Untuk database lokal yang memang disiapkan bagi aplikasi:

```powershell
php artisan migrate
php artisan db:seed --class=CatalogCategorySeeder
php artisan serve --host=127.0.0.1 --port=8000
```

Jangan menjalankan migration/reset terhadap database berisi data tanpa prosedur dan approval yang sesuai.

### Frontend React/Vite

Di terminal terpisah dari root repository:

```powershell
npm ci
Copy-Item .env.example .env
npm run dev
```

Frontend tersedia secara default di `http://localhost:5173`, API lokal di `http://127.0.0.1:8000/api/v1`. Sesuaikan `VITE_API_BASE_URL` bila alamat Laravel berbeda. Untuk production, mock fallback harus dinonaktifkan agar gangguan API tidak disamarkan sebagai data katalog contoh.

## Dokumentasi

- [Backend Laravel dan command operasional](backend/README.md)
- [Kontrak canonical API v1](docs/API_DOCUMENTATION.md)
- [Panduan deployment](docs/DEPLOYMENT_GUIDE.md)
- [Panduan dataset dan provenance](docs/DATA_GUIDE.md)
- [Panduan pengguna](docs/USER_GUIDE.md)
- [Dokumentasi service GenAI](README_Gen_AI.md)
- [Spesifikasi API historis frontend](LARAVEL_API_SPEC.md) — untuk kontrak terkini, gunakan dokumentasi API v1 di atas.

## Tim A26-CS258

- Muhammad Arrafi Rakka — Backend Developer
- Victor Kenji Santoso — Frontend Developer
- Muhammad Arifin Ilham — Data Science Specialist
- Najwa Agustin — Data Science Specialist
- Wina Okta Ramadhani — Next-Gen AI Engineer
- Aditya Mahyudi Ramadhan — Next-Gen AI Engineer

## Keamanan dan data

Jangan commit `.env`, API key, token, private key, database lokal, atau dataset transaksi/search privat. Gunakan `.env.example` sebagai template aman. Tinjau dry-run dan pastikan target environment sebelum menjalankan importer.

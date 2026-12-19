# Panduan Penggunaan Web — Catalog IQ (CV. Wahana Karya)

> **Dokumen Guideline Penggunaan Produk**  
> **Program Capstone Asah 2026 led by Dicoding supported by GoTo**  
> **ID Tim:** `A26-CS258` | **UMKM Mitra:** CV. Wahana Karya (KBLI 47411)

Dokumen ini menjelaskan langkah demi langkah cara menggunakan setiap fitur utama website **Catalog IQ** — mulai dari membuka web, menelusuri katalog dan filter, melihat detail produk, berkonsultasi dengan AI Chatbot, menghubungi WhatsApp PIC, hingga login dan membaca analitik di Executive Dashboard — beserta arti pesan, label status, dan hasil yang ditampilkan sistem.

---

## 1. Membuka Website & Memahami Indikator Status API

### Langkah Penggunaan
1. **Membuka Aplikasi Web:**
   - Buka URL website yang telah di-deploy, **atau**
   - Untuk penggunaan lokal di folder proyek (`D:\Dicoding\CAPSTONE PROJECT`), jalankan perintah `npm run dev` pada terminal lalu buka **`http://localhost:5173`** di browser.
2. **Melihat Indikator di Bar Atas (Topbar):**
   - Klik tombol `API:` di pojok kanan atas untuk memeriksa URL backend target (`http://localhost:8000/api`), tombol **Tes Ulang**, dan menu **Pengujian UI State (Black-Box QA)**.

### Arti Status & Pesan pada Topbar
| Indikator / Mode | Arti bagi Pengguna |
| :--- | :--- |
| **`API: Laravel Active`** *(titik hijau)* | Website terhubung aktif ke Backend Laravel (`/api/v1/health`) dan mengambil data langsung dari database. |
| **`API: Mock Ready`** *(ikon server biru)* | Server Backend Laravel belum aktif; mode *Smart Fallback* berjalan otomatis menggunakan 11 produk *Product Master V8* sehingga seluruh halaman tetap dapat digunakan dan didemonstrasikan. |
| **Menu QA (`Normal` / `Loading` / `Empty` / `Error`)** | Alat bantu pengujian UI untuk mensimulasikan kondisi loading skeleton, data kosong, atau gangguan koneksi server secara langsung. |

---

## 2. Menelusuri Katalog, Pencarian & Filter Kategori (`/`)

### Langkah Penggunaan
1. Pada halaman utama (**Katalog Pengadaan** `/`), ketik kata kunci perangkat pada kotak pencarian di bagian Hero (contoh: `laptop`, `notebook`, `desktop`, `komputer`, `kamera`, `lensa sony`, atau `printer`).
2. Klik salah satu pil **Kategori** untuk menyaring daftar produk:
   - `Semua Kategori` (`11` produk)
   - `Laptop & Notebook` (`4` produk: `WK-001`, `WK-002`, `WK-005`, `WK-007`)
   - `PC Desktop & AIO` (`3` produk: `WK-004`, `WK-006`, `WK-009`)
   - `Printer & Scanner` (`2` produk: `WK-010`, `WK-011`)
   - `Aksesoris & Periferal` (`2` produk: Video Conference `WK-003` & Lensa Kamera `WK-008`)
   - `Jaringan & Networking` (`0` produk)
   - `Server & Storage` (`0` produk)
3. Gunakan dropdown **Urutan** di sebelah kanan untuk mengurutkan hasil berdasarkan *Urutan Standar*, *Harga: Termurah*, *Harga: Tertinggi*, atau *Nama (A - Z)*.

### Arti Pesan, Badge Status & Kondisi Halaman
- **Pil Hijau `Tayang`:** Produk aktif tayang di etalase (`WK-003`, `WK-010`, `WK-011`) dan siap langsung dipesan.
- **Pil Kuning `Turun Tayang • Cek PIC`:** Produk berstatus *Tidak Tayang (Turun Tayang)* di etalase, tetapi tetap dapat disediakan sesuai permintaan pembeli melalui konfirmasi ke Pak Dwi (PIC).
- **Pil Merah `Kurasi Ditolak` / `Tidak Diproduksi`:** Produk berstatus kurasi ditolak atau sudah tidak diproduksi (`WK-005`, `WK-008`); klik **Chat PIC** untuk menanyakan unit pengganti yang setara.
- **Angka `(0)` & Tampilan *Empty State* ("Belum Ada Produk di Kategori ..."):** Muncul saat pengguna memilih kategori yang belum memiliki produk terdaftar (*Jaringan & Networking* atau *Server & Storage*) atau ketika kata kunci pencarian tidak cocok. Klik **Lihat Semua Kategori** untuk kembali atau **Ajukan Indent ke Pak Dwi** untuk pengadaan khusus via WhatsApp.
- **Tampilan *Error State* ("Gagal Mengambil Data Katalog"):** Muncul jika koneksi API ke backend gagal atau timeout. Klik tombol **Coba Muat Ulang** atau gunakan tombol **Hubungi Pak Dwi (PIC)**.

---

## 3. Pratinjau Cepat, Halaman Detail (KAK) & WhatsApp PIC

### Langkah Penggunaan
1. Klik tombol **Pratinjau** pada kartu produk untuk membuka jendela modal cepat tanpa meninggalkan halaman katalog, **atau** klik **Detail** untuk membuka halaman spesifikasi lengkap (`/product/:id`).
2. Periksa tabel **Spesifikasi Teknis Detail (Kerangka Acuan Kerja / KAK)** dan keterangan status produk.
3. Atur **Jumlah Unit** menggunakan tombol `-` / `+` untuk menghitung total estimasi anggaran pengadaan (`Harga Satuan × Jumlah Unit`).
4. Klik tombol hijau **Chat WhatsApp Pak Dwi (`N Unit`)** (atau **Chat PIC** langsung dari kartu produk).

### Arti Hasil yang Diperoleh
- Menekan tombol WhatsApp otomatis membuka tautan `wa.me` menuju nomor resmi PIC CV. Wahana Karya (**Pak Dwi**) dengan teks pesan yang sudah terisi otomatis (*nama produk, kode SKU, jumlah unit, dan estimasi total harga*) sehingga proses pengajuan **Surat Penawaran Harga (SPH)** menjadi cepat.

---

## 4. Konsultasi Pengadaan dengan AI Chatbot (RAG) (`/chatbot`)

### Langkah Penggunaan
1. Klik menu **AI Consultant (RAG)** di navigasi atas (`/chatbot`) **atau** klik tombol melayang **AI Assistant** di pojok kanan bawah dari halaman mana saja.
2. Ketik pertanyaan Anda di kotak pesan (contoh: *"Printer Epson EcoTank L6290 dan L5290 yang sedang tayang"* atau *"Detail Video Conference Camera Logitech GROUP (WK-003)"*), atau klik salah satu pertanyaan rekomendasi pada panel kiri, lalu tekan **Enter** / **Kirim**.
3. Jika membuka chatbot dari halaman detail suatu produk (`/chatbot?product=...`), asisten otomatis mengenali konteks produk yang sedang Anda tinjau.

### Arti Pesan & Badge pada Chatbot
| Label / Pesan di Chatbot | Arti yang Perlu Dipahami |
| :--- | :--- |
| **`Terhubung ke AI API Backend`** vs **`Mode Response Sementara (Simulasi Lokal)`** | Menunjukkan apakah jawaban berasal dari layanan AI FastAPI live (`/api/v1/chatbot/ask`) atau dari simulasi lokal berbasis 11 produk V8 saat backend offline. |
| **Badge `Intent: ...`** | Kategori maksud pertanyaan yang dideteksi sistem (contoh: `product_recommendation`, `product_catalog_search`, `non_catalog_product_request`, `human_consultation`, `rag_v4_response`). |
| **Respons Guardrails (`Intent: out_of_scope_guardrail`)** | Muncul jika pertanyaan di luar topik pengadaan IT CV. Wahana Karya (mis. cuaca atau resep masakan). Asisten menolak dengan sopan dan mengarahkan kembali ke katalog produk. |
| **Produk Terkait di Katalog & `Sumber RAG`** | Menampilkan sumber data referensi jawaban beserta kartu tautan langsung menuju detail produk terkait. |
| **Pesan Error ("Gagal Mengirim Pertanyaan ke AI")** | Muncul bila koneksi ke AI API bermasalah; tersedia tombol **Coba Lagi** untuk mengirim ulang kueri terakhir dan tombol **Hubungi Pak Dwi**. |

---

## 5. Executive Dashboard Analitik (`/dashboard`) — Khusus Staf & Pemilik UMKM

### Langkah Penggunaan
1. Buka menu **Executive Dashboard** pada navigasi atas (`/dashboard`).
2. **Jika Backend Laravel Aktif (`Login Staf UMKM`):**
   - Endpoint analitik terproteksi autentikasi Sanctum. Masukkan **Email Staf** dan **Password**, lalu klik **Masuk ke Dashboard**.
   - Apabila hanya ingin meninjau tampilan antarmuka dengan data simulasi lokal tanpa login server, klik tautan **Atau pratinjau Dashboard dengan Data Simulasi Lokal**.
   - Setelah masuk dengan akun staf, tombol **Logout Staf** tersedia di pojok kanan atas header Dashboard.
3. Tinjau **4 Kartu Statistik Utama**, arahkan kursor (*hover*) ke **Grafik Tren Pencarian & Konsultasi Mingguan** serta **Grafik Donat Proporsi Kategori** untuk melihat angka detail, lalu gunakan filter **Semua / Aktual UMKM / Simulasi Sintetis** pada tabel riwayat pesanan.

### Arti Label, Grafik & Tabel pada Dashboard
- **Badge Hijau `✓ Data Aktual UMKM` (dan panel `Transaksi Aktual UMKM`):** Menandai riwayat transaksi nyata dari CV. Wahana Karya sebagai data acuan bisnis yang valid.
- **Badge Kuning `Simulasi (Sintetis)` (dan panel `Transaksi Simulasi Sintetis`):** Menandai data pesanan buatan yang disiapkan khusus untuk simulasi pengujian agar terpisah secara transparan dari transaksi asli.
- **Grafik Tren Mingguan & Grafik Donat Kategori:** Memvisualisasikan tren jumlah pencarian, sesi chatbot, dan inquiry per minggu serta proporsi produk tiap kategori (`Laptop & Notebook`, `PC Desktop & AIO`, `Printer & Scanner`, `Aksesoris & Periferal`, `Jaringan & Networking`, `Server & Storage`).
- **Tabel *Aktivitas Search Logs Pengguna*:** Menampilkan kata kunci pencarian pengunjung, kategori yang dipilih, perangkat akses, waktu, serta jumlah hasil (`N Ditemukan` atau `0 Ditemukan`). Catatan **`0 Ditemukan`** membantu staf/pemilik UMKM mengidentifikasi produk yang sering dicari calon pembeli namun belum tersedia di katalog.

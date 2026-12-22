# Panduan Pengguna Catalog IQ

Panduan singkat untuk pelanggan dan staf CV Wahana Karya. Buka [Catalog IQ production](https://umkm-cv-wahana-karya.vercel.app). Backend API production berada di [Laravel Railway](https://umkm-cv-wahana-karya-production-a0abc861.up.railway.app). Integrasi frontend/backend, CORS, login staf, dan analytics API telah diuji berdasarkan laporan tim. Final acceptance testing dashboard frontend masih berjalan; panduan ini tidak menyatakan dashboard telah sepenuhnya diterima.

## Pelanggan

### 1. Membuka katalog

Buka halaman utama aplikasi. Katalog menampilkan produk publik. Produk dengan status permintaan dapat memerlukan konfirmasi PIC; stok yang terlihat bukan jaminan stok terkini.

> **Placeholder screenshot:** halaman katalog Catalog IQ — screenshot belum tersedia.

### 2. Mencari dan memfilter produk

Gunakan kolom pencarian untuk kata kunci produk/merek/spesifikasi, pilih kategori, lalu pilih pengurutan yang tersedia. Pilihan `Semua Kategori` menampilkan semua produk publik. Jika hasil kosong, coba kata kunci atau kategori lain.

### 3. Membuka detail produk

Pilih kartu produk untuk membuka detail. Halaman detail menampilkan informasi yang tersedia, seperti harga, stok tercatat, spesifikasi, dan status konfirmasi. Nilai yang tidak diketahui dapat kosong; jangan menafsirkannya sebagai nol.

### 4. Menghubungi PIC melalui WhatsApp

Gunakan tombol WhatsApp pada navigasi, katalog, atau detail produk. Tautan resmi aplikasi menuju `https://wa.me/6282177715665`. Tinjau pesan yang sudah diisi sebelum mengirim. Pengadaan resmi dan konfirmasi ketersediaan tetap dilakukan bersama PIC.

### 5. Menggunakan chatbot

Buka halaman **Chatbot** atau widget chat, tulis pertanyaan tentang produk/katalog, lalu kirim. Jawaban berasal dari layanan AI dan dapat meminta konfirmasi PIC. Jika chatbot memberi product ID, aplikasi hanya dapat membuka link katalog bila produk terkait ditemukan sebagai produk publik. Chatbot bukan konfirmasi transaksi atau stok.

> **Placeholder screenshot:** halaman chatbot — screenshot belum tersedia.

## Staf

### 6. Login

Buka `/dashboard`. Masukkan email dan password staf yang disediakan administrator CV Wahana Karya. Tidak ada pendaftaran staf publik. Token disimpan oleh aplikasi untuk sesi browser dan memiliki masa berlaku; bila sesi berakhir, login kembali.

> **Placeholder screenshot:** form login staf — screenshot belum tersedia.

### 7. Membaca dashboard analitik

Setelah login staf berhasil, dashboard meminta data dari API terproteksi. Ringkasan katalog dan pencarian hanya mencerminkan record yang tersedia di backend. Riwayat pencarian pada endpoint dashboard adalah search log runtime aktual. Data simulasi transaksi dan search log, bila telah diimpor, disajikan sebagai sumber terpisah melalui bagian analytics API.

Bedakan label **aktual** dan **simulasi**. Order value adalah nilai historis dataset, bukan bukti revenue yang diakui. `null` berarti metric tidak tersedia/belum didukung, sedangkan array kosong berarti belum ada item untuk ditampilkan. Jangan membaca conversion rate `null` sebagai 0%.

> **Placeholder screenshot:** dashboard analitik staf — screenshot belum tersedia.

### 8. Logout

Gunakan tombol **Logout** di dashboard setelah selesai. Aplikasi meminta backend mencabut token staf yang sedang dipakai dan membersihkan sesi browser.

## Bantuan

Untuk pertanyaan ketersediaan, penawaran, atau kesulitan penggunaan, hubungi PIC melalui tombol WhatsApp di aplikasi. Jangan kirim password, token login, atau informasi rahasia melalui chatbot/WhatsApp.

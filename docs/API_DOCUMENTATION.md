# Catalog IQ API v1

Sumber kebenaran dokumen ini adalah `backend/routes/api.php`, Form Request, controller, resource, dan service backend. Base URL lokal contoh: `http://127.0.0.1:8000/api/v1`. Production base URL diberikan oleh deployment Laravel; jangan menambahkan `/api/v1` dua kali.

Semua response v1 berbentuk JSON. Sukses memakai `{"status":"success","data":...}`. Error validasi memakai HTTP 422 dan bentuk `{"status":"error","code":"validation_error","message":"Validation failed.","errors":{"field":["..."]}}`.

## Endpoint canonical (11)

| Method | Path | Akses | Kegunaan |
|---|---|---|---|
| GET | `/health` | Publik | Status API Laravel |
| GET | `/products` | Publik | Daftar/search/filter/sort produk publik |
| GET | `/products/{id}` | Publik | Detail dengan ID integer Laravel |
| GET | `/categories` | Publik | Kategori frontend dan opsi virtual `all` |
| POST | `/chatbot/ask` | Publik, rate-limited | Adapter Laravel ke FastAPI |
| POST | `/analytics/search-logs` | Publik, rate-limited | Catat pencarian runtime aktual |
| POST | `/auth/login` | Publik, rate-limited | Login staf dan penerbitan Sanctum token |
| GET | `/auth/me` | Bearer + staf | Profil staf aktif |
| POST | `/auth/logout` | Bearer | Cabut token aktif |
| GET | `/analytics/summary` | Bearer + staf | Ringkasan dashboard |
| GET | `/analytics/search-logs` | Bearer + staf | Riwayat pencarian runtime aktual |

Path di tabel relatif terhadap `/api/v1`.

## Health

`GET /health`

```json
{
  "status": "success",
  "data": {
    "service": "Catalog IQ API",
    "version": "v1",
    "timestamp": "2026-12-20T00:00:00.000000Z"
  }
}
```

`id`, `product_code`, and text fields are strings/integer/null as shown; `price` and `stock` are integer or `null`; `requires_confirmation` is boolean; `specifications` is a JSON object/array; `features` and `tags` are arrays. Harga disimpan integer IDR. Field private seperti `source_metadata`, catatan internal, bukti spesifikasi, dan dokumen sumber tidak masuk resource.

Timestamp dibuat server saat request.

## Katalog produk

### `GET /products`

Query opsional: `search` string maksimal 120 karakter; `category` salah satu dari `all`, `laptop`, `desktop`, `networking`, `printer`, `server`, `accessories`; `sort_by` salah satu dari `default`, `price_asc`, `price_desc`, `name_asc`. Tidak ada pagination envelope.

Contoh: `GET /products?search=laptop&category=all&sort_by=price_asc`

```json
{
  "status": "success",
  "data": [{
    "id": 1,
    "product_code": "WK-001",
    "listing_status": "Tidak Tayang (bisa diminta)",
    "availability_status": "on_request",
    "requires_confirmation": true,
    "name": "Nama produk dari katalog",
    "category": "laptop",
    "category_name": "Laptop & Notebook",
    "brand": "Lenovo",
    "sku": null,
    "price": 22188900,
    "price_formatted": "Rp 22.188.900",
    "stock": 2,
    "stock_status": null,
    "tkdn_status": null,
    "image": null,
    "short_desc": null,
    "description": null,
    "specifications": {},
    "features": [],
    "tags": []
  }]
}
```

Field optional yang belum tersedia dapat bernilai `null`; collections JSON tetap array/object sesuai resource. Daftar hanya memuat produk dalam public scope.

### `GET /products/{id}`

`id` adalah integer primary key positif Laravel, bukan `product_code`. Response `data` satu object dengan field yang sama seperti item pada daftar. Produk tersembunyi atau tidak ditemukan menghasilkan 404; ID bukan integer menghasilkan 422. Kode seperti `WK-010` tetap string dan saat ini dicocokkan frontend terhadap `product_code` dari public list sebelum membuka route detail integer.

### `GET /categories`

Response: `data` berupa array object `{ "id": string, "name": string }`. Item virtual pertama adalah `{"id":"all","name":"Semua Kategori"}`; `all` bukan database category. Slug lain berasal dari kategori tersimpan dan stabil untuk filter.

```json
{"status":"success","data":[{"id":"all","name":"Semua Kategori"},{"id":"laptop","name":"Laptop & Notebook"}]}
```

## Chatbot

### `POST /chatbot/ask`

Rate limit configurable `CATALOG_IQ_CHATBOT_RATE_LIMIT` (default 10 request/menit per limiter key/IP). `text` wajib, di-trim, 1–2000 karakter. `session_id` opsional nullable string maksimal 128 karakter; tidak diteruskan ke FastAPI dan tidak memberi memory multi-turn.

```json
{"text":"Apakah tersedia printer Epson?","session_id":"session-demo"}
```

```json
{"status":"success","data":{"reply":"Jawaban dari layanan chatbot.","product_id":"WK-010"}}
```

`product_id` adalah Product Master string ID atau `null`. Laravel hanya meneruskan product code yang ditemukan pada public catalog; saat guardrail blocked, escalation ke PIC, atau intent `human_consultation`, ID link disuppress. Error upstream dinormalisasi: 502 `ai_service_unavailable`, 504 `ai_service_timeout`; detail upstream tidak diekspos.

## Search logs

### `POST /analytics/search-logs` — runtime aktual

Publik, maksimal 30 request/menit. `query` required string 1–200 karakter, di-trim; `category_filter` optional sesuai kategori canonical; `results_count` optional integer ≥0 tetapi tidak dipercaya sebagai hasil final; backend menghitung ulang dari catalog. `timestamp` optional nullable date, tetapi waktu otoritatif disimpan oleh server.

```json
{"query":"laptop","category_filter":"all","results_count":2}
```

HTTP 201:

```json
{"status":"success","data":{"id":1,"query":"laptop","category_filter":"all","results_count":2,"created_at":"2026-12-20T00:00:00.000000Z"}}
```

### `GET /analytics/search-logs` — staff

Memerlukan `Authorization: Bearer <token>`. Query: `search` nullable string max 100; `category` kategori canonical termasuk `all`; `date_from`/`date_to` format `YYYY-MM-DD` dengan `date_to >= date_from`; `page` integer ≥1; `per_page` integer 1–100 (default 20). Hasil terbaru dulu. Tanggal ditafsirkan dalam timezone analytics `Asia/Jakarta`; batas akhir tanggal inklusif.

```json
{
  "status":"success",
  "data":[{"id":1,"query":"laptop","category_filter":"all","results_count":2,"created_at":"2026-12-20T00:00:00.000000Z"}],
  "meta":{"current_page":1,"per_page":20,"total":1,"last_page":1}
}
```

Endpoint ini membaca `search_logs` aktual, bukan tabel simulasi. Query tertentu dimasker untuk pola email, nomor 16 digit, dan nomor telepon; masking berbasis pola bukan anonimisasi menyeluruh.

## Autentikasi staf (Sanctum Bearer Token)

Tidak ada registrasi publik. Login rate limit default 5 per email dan 30 per IP per menit (`CATALOG_IQ_LOGIN_RATE_LIMIT`, `CATALOG_IQ_LOGIN_IP_RATE_LIMIT`). Role pengguna harus `staff`; password salah, akun non-staf, dan email tidak terdaftar mendapat error generik 401. Token punya ability `staff:access` dan default kedaluwarsa setelah 480 menit (`SANCTUM_TOKEN_EXPIRATION`).

### `POST /auth/login`

```json
{"email":"staff@example.test","password":"<password>"}
```

```json
{"status":"success","data":{"access_token":"<token-rahasia>…","token_type":"Bearer","expires_at":"2026-12-20T08:00:00.000000Z","user":{"id":1,"name":"Staf","email":"staff@example.test","role":"staff"}}}
```

Jangan menyalin contoh token atau credential sungguhan. Response auth mengirim header no-store.

### `GET /auth/me`

Header `Authorization: Bearer <token>`. Response: `{"status":"success","data":{"id":1,"name":"Staf","email":"staff@example.test","role":"staff"}}`. Role diverifikasi dari database.

### `POST /auth/logout`

Header Bearer yang sama. Mencabut hanya token aktif:

```json
{"status":"success","data":{"message":"Berhasil logout."}}
```

## Analytics summary (staff)

### `GET /analytics/summary`

Wajib Bearer token staf. Envelope `status/data`; object `data` memiliki field berikut:

- `stats`: `total_products`, `active_categories`, `total_search_queries` integer; `total_inquiries_this_month`, `actual_orders_count`, `simulated_orders_count`, `conversion_rate` number/integer atau `null` sesuai dukungan data.
- `weekly_trends`: array `{period:string,date_range:string,searches:int,inquiries:null,chatbot_sessions:null,is_complete:boolean}`. Minggu Senin–Minggu, timezone analytics; current week belum lengkap.
- `orders`: array legacy saat ini kosong (`[]`).
- `category_distribution`: array `{category:string,name:string,count:int,percentage:number}` untuk produk publik.
- `trending_searches`: array `{keyword:string,count:int,trend:null}` untuk log runtime aktual.
- `data_availability`: boolean flags `catalog`, `search_logs`, `orders`, `actual_orders`, `simulated_orders`, `simulated_search_logs`, `inquiries`, `chatbot_sessions`, `conversion_rate`.
- `catalog_analytics`: `total_stored_products:int`, `total_public_products:int`, `total_listed_products:int`, `recorded_stock:{known_units:int,unknown_stock_products:int}`, `average_public_price:number|null`, `brand_distribution:[{brand:string,count:int}]`, `category_distribution:[{category:string,name:string,count:int}]`, `availability_distribution:[{availability_status:string,count:int}]`.
- `transaction_analytics`: object `{actual,simulated}`. Tiap source memiliki `order_count:int`, `ordered_quantity:int`, `order_value:int`, `average_order_value:number|null`, `monthly_trends:[{month:string,orders:int,order_value:int}]`, `procurement_method_distribution:[{label:string,count:int}]`, `order_status_distribution:[{label:string,count:int}]`, `top_confirmed_products:[{product_id:int,source_product_code:string|null,historical_product_name:string|null,quantity:int,subtotal:int|string}]`, dan `unconfirmed_product_references:[{source_product_code:string|null,historical_product_name:string|null,product_match_status:string,quantity:int|string}]`. Ranking confirmed memakai hanya FK produk matched; tentative/unmatched/unverified tetap di array unconfirmed.
- `search_analytics`: object `{actual,simulated}`. Tiap source memiliki `total_searches:int`, `successful_searches:int`, `zero_result_searches:int`, `search_success_rate:number|null`, `zero_result_rate:number|null`, `popular_keywords:[{keyword:string,count:int}]`, `category_distribution:[{category:string,count:int}]`.

Response shape ilustratif (nilai dinamis; array dapat terisi setelah data tersedia):

```json
{
  "status":"success",
  "data":{
    "stats":{"total_products":8,"active_categories":5,"total_inquiries_this_month":null,"total_search_queries":0,"actual_orders_count":null,"simulated_orders_count":null,"conversion_rate":null},
    "weekly_trends":[{"period":"Week 1","date_range":"2026-11-30 / 2026-12-06","searches":0,"inquiries":null,"chatbot_sessions":null,"is_complete":true}],
    "orders":[],
    "category_distribution":[{"category":"laptop","name":"Laptop & Notebook","count":3,"percentage":37.5}],
    "trending_searches":[],
    "data_availability":{"catalog":true,"search_logs":true,"orders":false,"actual_orders":false,"simulated_orders":false,"simulated_search_logs":false,"inquiries":false,"chatbot_sessions":false,"conversion_rate":false},
    "catalog_analytics":{"total_stored_products":11,"total_public_products":8,"total_listed_products":3,"recorded_stock":{"known_units":0,"unknown_stock_products":0},"average_public_price":null,"brand_distribution":[],"category_distribution":[],"availability_distribution":[]},
    "transaction_analytics":{"actual":{"order_count":0,"ordered_quantity":0,"order_value":0,"average_order_value":null,"monthly_trends":[],"procurement_method_distribution":[],"order_status_distribution":[],"top_confirmed_products":[],"unconfirmed_product_references":[]},"simulated":{"order_count":0,"ordered_quantity":0,"order_value":0,"average_order_value":null,"monthly_trends":[],"procurement_method_distribution":[],"order_status_distribution":[],"top_confirmed_products":[],"unconfirmed_product_references":[]}},
    "search_analytics":{"actual":{"total_searches":0,"successful_searches":0,"zero_result_searches":0,"search_success_rate":null,"zero_result_rate":null,"popular_keywords":[],"category_distribution":[]},"simulated":{"total_searches":0,"successful_searches":0,"zero_result_searches":0,"search_success_rate":null,"zero_result_rate":null,"popular_keywords":[],"category_distribution":[]}}
  }
}
```

Contoh angka di atas hanya menjelaskan tipe dan bentuk payload, bukan snapshot live. Rates kosong bernilai `null`, bukan 0%; collection kosong berarti belum ada record. `recorded_stock.known_units` menjumlah stok tercatat produk publik dan bukan jaminan stok siap jual. Nilai order adalah nilai historis order, bukan revenue yang diakui. Actual dan simulated tidak digabung. Data inquiry dan conversion tidak tersedia, jadi tetap `null`/false.

`total_listed_products` menghitung record tersimpan dengan `availability_status=listed`, sedangkan `total_public_products` memakai public scope (produk aktif dengan status `listed` atau `on_request`). `total_products` dan `active_categories` pada `stats` juga mengikuti public scope.

## Error dan status

| HTTP | Arti umum |
|---:|---|
| 200 | Request berhasil |
| 201 | Search log runtime tersimpan |
| 401 | Belum autentikasi/kredensial login tidak valid |
| 403 | Token valid tetapi role/akses tidak memadai |
| 404 | Produk/resource tidak ditemukan atau tersembunyi |
| 422 | Validasi request gagal |
| 429 | Rate limit; response menyertakan `Retry-After` bila disediakan middleware |
| 500 | Error internal generik |
| 502 | AI upstream unavailable/malformed/failure |
| 504 | Timeout chatbot terkonfirmasi |

Contoh upstream chatbot:

```json
{"status":"error","code":"ai_service_unavailable","message":"Layanan chatbot sedang tidak dapat dihubungi. Silakan coba kembali."}
```

## Legacy routes

Route katalog unversioned masih dipertahankan sementara untuk kompatibilitas: `GET /api/health`, `GET /api/products`, `GET /api/products/{id}`, `GET /api/categories`, `POST /api/analytics/search-logs`. Gunakan `/api/v1` untuk integrasi baru. Tidak ada alias legacy untuk chatbot, auth, atau protected analytics.

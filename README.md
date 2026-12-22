# ExploreHub

ExploreHub adalah platform inspirasi perjalanan untuk membantu masyarakat menemukan destinasi dan aktivitas wisata di Indonesia, menjelajahi lokasi melalui peta, dan mengirim permintaan perjalanan kepada tim ExploreHub.

## Fitur yang tersedia

- Landing page editorial responsif dengan identitas warna forest green, cream, terracotta, dan lime.
- Katalog destinasi yang mengambil data melalui REST API, dilengkapi pencarian, filter kategori, detail, loading, error state, dan fallback data lokal.
- Halaman kurasi destinasi yang dirender di sisi server menggunakan PHP dan OOP.
- Peta interaktif Leaflet, filter pengalaman, pencarian kota, dan permintaan lokasi perangkat.
- Formulir perjalanan dengan validasi sisi server, token CSRF, penyimpanan permintaan ke file JSON, dan tautan konfirmasi WhatsApp.
- REST API untuk membaca dan mengelola destinasi, autentikasi JWT, pengiriman permintaan perjalanan, serta unggah gambar.
- CORS dengan daftar origin yang dapat dikonfigurasi.
- Metadata SEO, robots.txt, sitemap dinamis, semantic HTML, dan gambar lazy loading.

## Struktur proyek

```text
explorehub/
├── app/                 # Model, repository, controller
├── assets/              # CSS, JavaScript, dan dataset sumber
├── classes/             # Class ExploreHub dan AdventureProgram
├── database/schema.sql  # Skema MySQL untuk pengembangan database
├── docs/                # Dokumentasi desain dan panduan
├── public/              # Halaman publik, API, gambar unggahan
├── storage/             # Data permintaan (tidak boleh diakses publik)
├── index.php            # Entry point
└── router.php           # Router PHP built-in server dan proteksi storage
```

## Menjalankan di laptop (XAMPP / PHP)

Persyaratan: PHP 8.1 atau lebih baru dengan ekstensi `json`, `fileinfo`, dan `openssl`.

1. Ekstrak folder proyek.
2. Buka terminal di folder `explorehub`.
3. Jalankan:

```bash
php -S 0.0.0.0:8080 router.php
```

4. Buka `http://127.0.0.1:8080/`.

Halaman lain:

- `http://127.0.0.1:8080/public/maps.html`
- `http://127.0.0.1:8080/public/booking.php`
- `http://127.0.0.1:8080/public/program-prioritas.php`
- `http://127.0.0.1:8080/public/mvc-home.php` (varian halaman MVC yang tersedia untuk pemeriksaan implementasi)

Untuk XAMPP Apache, letakkan folder proyek di `htdocs`, aktifkan Apache, lalu akses `http://localhost/explorehub/`. Pastikan `mod_rewrite` aktif agar endpoint API bersih dapat digunakan. Jika memakai PHP built-in server, gunakan `router.php` seperti perintah di atas agar folder storage tidak bisa diakses langsung.

## Menjalankan di Android / Termux

```bash
pkg update && pkg upgrade -y
pkg install php unzip -y
termux-setup-storage
cd ~/storage/downloads
unzip ExploreHub-final.zip
cd explorehub
php -S 0.0.0.0:8080 router.php
```

Buka browser Android dan akses `http://127.0.0.1:8080/`. Jangan menutup sesi Termux selama pengujian. Untuk akses dari perangkat lain pada jaringan Wi-Fi yang sama, gunakan IP lokal HP dan port `8080`; jangan membuka server development ke internet publik.

## REST API

Endpoint dapat dipanggil melalui `/api/...` saat menggunakan `router.php` atau Apache dengan rewrite aktif. Alternatif langsung: `/public/api/index.php?path=...`.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/api/destinations` | Publik | Daftar destinasi |
| GET | `/api/destinations/{id}` | Publik | Detail destinasi |
| POST | `/api/auth/login` | Publik | Menerbitkan JWT admin |
| POST | `/api/destinations` | JWT | Menambah destinasi |
| PUT/PATCH | `/api/destinations/{id}` | JWT | Memperbarui destinasi |
| DELETE | `/api/destinations/{id}` | JWT | Menghapus destinasi |
| POST | `/api/destinations/{id}/image` | JWT | Unggah JPG, PNG, atau WebP (maks. 3 MB) |
| POST | `/api/bookings` | Publik | Menyimpan permintaan perjalanan |
| GET | `/api/bookings` | JWT | Melihat permintaan perjalanan |

### Konfigurasi autentikasi dan CORS

Atur environment variable di server. Jangan menyimpan password atau secret asli di file yang dipublikasikan.

```bash
export EXPLOREHUB_ADMIN_EMAIL="admin@domainmu.id"
export EXPLOREHUB_ADMIN_PASSWORD="gunakan-password-kuat"
export EXPLOREHUB_JWT_SECRET="gunakan-random-secret-minimal-32-karakter"
export EXPLOREHUB_ALLOWED_ORIGINS="http://localhost:8080,https://domainmu.id"
export EXPLOREHUB_BASE_URL="https://domainmu.id"
```

Login menggunakan POST JSON ke `/api/auth/login`, lalu kirim token pada header `Authorization: Bearer TOKEN` untuk endpoint terlindungi. Token berlaku satu jam. Ganti seluruh contoh konfigurasi sebelum deployment.

Contoh request:

```bash
curl http://127.0.0.1:8080/api/destinations

curl -X POST http://127.0.0.1:8080/api/auth/login \\
  -H 'Content-Type: application/json' \\
  -d '{"email":"admin@domainmu.id","password":"gunakan-password-kuat"}'
```

## Penyimpanan data dan database

Untuk memudahkan pengujian di Android/Termux tanpa server database, implementasi saat ini menyimpan permintaan dan perubahan katalog API pada file JSON di folder `storage/`. Folder tersebut dilindungi dari akses web melalui `router.php` dan `.htaccess`.

`database/schema.sql` disediakan sebagai skema MySQL untuk tahap migrasi ke database production. **Skema SQL tersebut belum menjadi backend aktif pada versi ini**; API saat ini menggunakan penyimpanan JSON. Jangan menggunakan penyimpanan file JSON sebagai database utama untuk trafik publik atau banyak admin secara bersamaan. Untuk peluncuran publik, migrasikan penyimpanan ke MySQL/MariaDB, siapkan backup, dan uji konkurensi.

## Catatan konten dan reservasi

Informasi harga pada katalog merupakan perkiraan awal dan dapat berubah. Ketersediaan, fasilitas, izin aktivitas, kontak penyedia, serta kondisi operasional destinasi harus diverifikasi sebelum publikasi komersial. ExploreHub saat ini mengumpulkan permintaan perjalanan dan meneruskan pengguna ke WhatsApp; belum memproses pembayaran atau menjamin slot reservasi.

WhatsApp ExploreHub: **0813-5947-3372**.

## Checklist sebelum hosting publik

- [ ] Isi kredensial admin dan JWT secret yang kuat pada environment hosting.
- [ ] Tentukan domain dan HTTPS aktif.
- [ ] Migrasikan penyimpanan JSON ke MySQL/MariaDB sebelum menerima trafik nyata.
- [ ] Verifikasi seluruh harga, foto, deskripsi, fasilitas, dan izin penyedia.
- [ ] Uji alur booking, CORS, JWT, CRUD, dan upload pada hosting.
- [ ] Pastikan folder `storage/` tidak dapat diakses publik.
- [ ] Atur `EXPLOREHUB_BASE_URL` sesuai domain dan periksa sitemap/canonical.
- [ ] Siapkan backup database, file unggahan, serta kebijakan privasi.

## Pemetaan kompetensi perkuliahan

| Materi | Bukti pada proyek |
|---|---|
| HTML & CSS | Halaman semantik, layout responsif, form, navigasi |
| JavaScript | DOM, event, pencarian, filter, validasi dan modal |
| Fetch API & JSON | Katalog mengonsumsi REST API dan fallback lokal |
| PHP procedural & SSR | Form booking, validasi, output dinamis |
| OOP PHP | `ExploreHub`, `AdventureProgram`, `Destination` |
| MVC | `HomeController`, `DestinationRepository`, `app/Views/home.php` |
| Database | Skema MySQL tersedia; koneksi database aktif masih perlu integrasi |
| REST API & CRUD | Endpoint destinasi GET/POST/PUT/DELETE |
| JWT & middleware | Token HMAC diverifikasi pada endpoint terlindungi |
| File upload | Validasi MIME/ukuran dan penyimpanan gambar |
| CORS | Allowlist origin melalui environment variable |
| SEO & optimasi | Metadata, semantic structure, robots, sitemap, lazy loading |

**Catatan kesesuaian framework:** arsip baseline yang dipilih berisi PHP native, bukan instalasi Laravel. Karena itu endpoint API, JWT, CRUD, dan upload di sini dibuat dengan PHP native. Ini tidak boleh dipresentasikan sebagai implementasi Laravel/Eloquent. Jika rubrik dosen mewajibkan Laravel secara eksplisit, diperlukan backend Laravel terpisah yang belum ada di ZIP baseline ini.

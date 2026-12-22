# ExploreHub — Checklist Pengujian

## A. Halaman publik
- [ ] Beranda terbuka tanpa error dan semua gambar utama tampil.
- [ ] Navigasi menuju katalog, kurasi, peta, dan booking berfungsi.
- [ ] Layout diperiksa pada lebar layar HP, tablet, dan desktop.
- [ ] Pencarian destinasi mengubah hasil secara langsung.
- [ ] Filter kategori dapat digunakan dan dapat di-reset.
- [ ] Tombol detail membuka modal yang benar.
- [ ] Modal dapat ditutup dengan tombol dan klik area luar.
- [ ] Saat API gagal, error state dan tombol coba lagi tampil.
- [ ] Fallback lokal dapat menampilkan daftar destinasi.

## B. Peta
- [ ] Peta Leaflet termuat saat koneksi tersedia.
- [ ] Marker dapat diklik dan menampilkan informasi.
- [ ] Filter Air, Alam, dan Adrenalin bekerja.
- [ ] Pencarian kota yang didukung memindahkan tampilan peta.
- [ ] Izin lokasi diminta dan penanganan izin ditolak tampil dengan benar.
- [ ] Tombol dari popup menuju halaman booking dengan parameter terisi.

## C. Booking
- [ ] Form menolak field wajib yang kosong.
- [ ] Tanggal lampau ditolak.
- [ ] Jumlah peserta di luar 1–100 ditolak.
- [ ] Nomor WhatsApp yang tidak valid ditolak.
- [ ] Token CSRF wajib ada.
- [ ] Permintaan valid disimpan dan menghasilkan kode referensi.
- [ ] Pesan WhatsApp berisi detail permintaan yang benar.
- [ ] Jelaskan bahwa penyimpanan permintaan bukan konfirmasi slot/pembayaran.

## D. API, JWT, CRUD, CORS, upload
- [ ] GET `/api/destinations` mengembalikan JSON.
- [ ] GET `/api/destinations/{id}` mengembalikan satu destinasi.
- [ ] Login tanpa kredensial environment menghasilkan 503.
- [ ] Login dengan kredensial valid menghasilkan JWT.
- [ ] POST/PUT/DELETE tanpa JWT menghasilkan 401.
- [ ] POST destinasi dengan JWT menghasilkan 201.
- [ ] PUT destinasi dengan JWT memperbarui data.
- [ ] DELETE destinasi dengan JWT menghapus data.
- [ ] Upload menerima JPG/PNG/WebP maksimal 3 MB.
- [ ] Upload menolak file non-gambar dan file terlalu besar.
- [ ] Origin yang diizinkan mendapat header CORS; origin lain tidak.
- [ ] File storage tidak bisa diakses langsung melalui URL.

## E. SEO dan deployment
- [ ] Title dan description sesuai isi halaman.
- [ ] Heading utama dan struktur semantic HTML diperiksa.
- [ ] Alt text gambar tersedia.
- [ ] robots.txt dan sitemap.php dapat dibuka.
- [ ] HTTPS dan domain final dikonfigurasi pada hosting.
- [ ] Harga, fasilitas, foto, penyedia, dan izin diverifikasi.
- [ ] JSON storage diganti MySQL/MariaDB sebelum trafik produksi.
- [ ] Backup dan kebijakan privasi disiapkan.

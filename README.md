# Lab10Web — Praktikum 12: Integrasi API dan Web Dinamis

Pengembangan lanjutan dari Praktikum 10 (PHP OOP & Framework Modular) dan Praktikum 11 (Autentikasi & Session).
Pada praktikum ini ditambahkan **REST API** sederhana untuk resource `artikel`, yang diakses dari browser menggunakan **Fetch API (AJAX)** tanpa reload halaman.

## Struktur Project

```
Lab10Web/
├── class/
│   ├── Database.php
│   ├── Form.php
│   └── Auth.php
├── api/
│   └── artikel.php            [BARU] endpoint REST API
├── assets/js/
│   └── artikel-api.js         [BARU] Fetch GET & POST
├── module/
│   ├── artikel/
│   │   └── api-demo.php       [BARU] halaman pemanggil API
│   ├── auth/
│   └── dashboard/
├── template/
├── config.php
├── index.php
└── .htaccess
```

## Cara Menjalankan

1. Jalankan **Apache** dan **MySQL** (XAMPP/Laragon).
2. Letakkan folder project di `htdocs` (XAMPP) atau `www` (Laragon) dengan nama `Lab10Web`.
3. Pastikan database dan tabel `artikel` (kolom `id`, `judul`, `isi`) sudah ada dan `config.php` sudah benar.
4. Buka `http://localhost/Lab10Web/` lalu login (Praktikum 11).
5. Buka halaman demo: `http://localhost/Lab10Web/artikel/api-demo` (sesuaikan dengan route di `index.php`).
6. Uji endpoint langsung: `http://localhost/Lab10Web/api/artikel.php`.

> Jika nama folder/virtual host berbeda, ubah `BASE_URL` di `assets/js/artikel-api.js` dan path `<script>` di `api-demo.php`.

## Daftar Endpoint

Base URL: `http://localhost/Lab10Web/api/artikel.php`

| Method | URL | Auth | Fungsi |
|--------|-----|------|--------|
| GET | `/api/artikel.php` | Tidak | Daftar semua artikel |
| GET | `/api/artikel.php?id=5` | Tidak | Satu artikel |
| POST | `/api/artikel.php` | Login + CSRF | Tambah artikel |
| PUT | `/api/artikel.php?id=5` | Login + CSRF | Ganti seluruh artikel |
| PATCH | `/api/artikel.php?id=5` | Login + CSRF | Ubah sebagian artikel |
| DELETE | `/api/artikel.php?id=5` | Login + CSRF | Hapus artikel |

## Format Request & Response

Semua response berformat JSON (`Content-Type: application/json; charset=utf-8`).

**GET daftar** → `200 OK`
```json
{ "success": true, "data": [ { "id": 1, "judul": "Belajar API", "isi": "Isi artikel" } ] }
```
Jika tabel kosong, `data` berupa array kosong `[]`.

**POST** — request:
```http
POST /Lab10Web/api/artikel.php
Content-Type: application/json
X-CSRF-Token: <token>

{ "judul": "Judul baru", "isi": "Isi artikel" }
```
Response `201 Created`:
```json
{ "success": true, "message": "Artikel berhasil ditambahkan", "id": 7 }
```

**PUT** — kedua field wajib. **PATCH** — cukup field yang diubah, contoh `{ "judul": "Judul revisi" }`.

**DELETE** — tanpa body, ID lewat query string.

## Status HTTP

| Status | Kapan terjadi |
|--------|---------------|
| 200 | GET/PUT/PATCH/DELETE berhasil |
| 201 | POST berhasil membuat data |
| 400 | Input kosong / ID tidak valid |
| 401 | Belum login |
| 403 | Token CSRF tidak valid |
| 404 | Artikel tidak ditemukan |
| 405 | Method tidak didukung |
| 500 | Error server / database (pesan umum) |

## Autentikasi & Keamanan

- **Autentikasi**: operasi tulis (POST/PUT/PATCH/DELETE) memeriksa `$_SESSION['user']`. Jika belum login, API mengembalikan **401 JSON** (bukan redirect HTML).
- **CSRF**: karena memakai cookie session, request tulis wajib mengirim header `X-CSRF-Token`. Token dibuat di `api-demo.php`, disimpan di session, dan dikirim JavaScript lewat `<meta name="csrf-token">`. Server membandingkan dengan `hash_equals()`.
- **Prepared statement** pada semua query yang memakai input.
- **Validasi server**: `trim()`, field wajib, ID divalidasi `FILTER_VALIDATE_INT`.
- **Anti-XSS**: frontend memakai `textContent`, bukan `innerHTML`.
- **Error handling**: detail exception hanya masuk `error_log`, client hanya menerima pesan umum.
- Tidak ada password/secret di JavaScript, dan `password_hash` tidak pernah dikirim di response.

## Pengujian dengan curl (opsional)

```bash
# GET
curl http://localhost/Lab10Web/api/artikel.php

# POST tanpa login -> 401
curl -i -X POST http://localhost/Lab10Web/api/artikel.php \
  -H "Content-Type: application/json" -d '{"judul":"a","isi":"b"}'

# Method tidak didukung -> 405
curl -i -X OPTIONS http://localhost/Lab10Web/api/artikel.php
```

Untuk POST/PUT/PATCH/DELETE yang berhasil, lebih mudah diuji dari halaman demo (karena memerlukan cookie session + token CSRF).

## Catatan Integrasi

- Class `Database` diasumsikan punya properti `conn` (mysqli) yang bisa diakses. Jika `private/protected`, tambahkan method publik di `Database.php` dan ganti baris `$conn = $db->conn;` di `api/artikel.php`.
- Daftarkan route `artikel/api-demo` pada whitelist `index.php`.
- CRUD (Praktikum 10) dan login/session (Praktikum 11) tidak diubah.

## Kendala dan Debugging

*(Isi dengan pengalaman Anda sendiri, contoh di bawah. Hapus atau ganti.)*

- Endpoint mengembalikan HTML error → periksa path `require_once` dan nama tabel/kolom, lihat log Apache.
- `Unexpected token '<'` di Console → ada output HTML/warning PHP sebelum JSON; cek Network → Response.
- POST selalu 403 → token CSRF belum terkirim; pastikan `<meta name="csrf-token">` ada di halaman dan `session_start()` aktif.

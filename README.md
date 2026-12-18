# Tes Laravel DDMS — Manajemen Peralatan

Aplikasi sederhana untuk mengelola data peralatan. Ada dua role:

- **admin**: melihat, menambah, mengubah, dan menghapus peralatan.
- **viewer**: hanya melihat daftar dan detail. Form ubah tampil dalam mode baca saja. Percobaan ubah data ditolak di backend (403). Viewer tidak melihat kode peralatan sama sekali: kode tidak ada di UI maupun di respons API.

Stack: Laravel 11, PHP 8.2+, MySQL 8 / MariaDB 10.6+, Blade dengan JavaScript `fetch`, Tailwind via Vite, PHPUnit.

## Instalasi dan menjalankan

Butuh PHP 8.2+, Composer, Node.js, dan MySQL/MariaDB yang sudah berjalan.

```bash
git clone <url-repo>
cd <nama-folder-repo>

composer install
cp .env.example .env
php artisan key:generate

# Isi konfigurasi database di .env (lihat bagian "Setup database")
php artisan migrate --seed

npm install
npm run build        # wajib: aset Vite dipakai layout (public/build tidak di-commit)

php artisan serve
```

Buka `http://127.0.0.1:8000`, lalu login dengan salah satu akun uji di bawah.

Untuk pengembangan dengan hot reload, jalankan `npm run dev` di terminal terpisah sebagai pengganti `npm run build`.

## Setup database

`.env.example` memakai MySQL dengan nama database `ddms`. Buat database dan user lokal Anda sendiri, lalu isi `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ddms
DB_USERNAME=<user-db-lokal>
DB_PASSWORD=<password-db-lokal>
```

```sql
CREATE DATABASE ddms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu jalankan `php artisan migrate --seed`. Seeder membuat:

- 3 kategori: Elektronik, Furnitur, Perlengkapan Kantor
- 8 peralatan contoh (`EQP-001` sampai `EQP-008`)
- 2 akun uji (lihat di bawah)

`.env` berisi kredensial lokal dan tidak di-commit (sudah ada di `.gitignore`). Jangan memasukkan password pribadi atau API key ke README, commit, atau `.env.example`.

## Akun uji

| Role   | Email                 | Password   | Hak akses                        |
|--------|-----------------------|------------|----------------------------------|
| admin  | `admin@example.test`  | `password` | lihat, tambah, ubah, hapus       |
| viewer | `viewer@example.test` | `password` | lihat saja                       |

Akun ini hanya dibuat untuk pengujian lokal. Seeder melewatinya di environment `production`. Jangan dipakai di lingkungan lain.

## Route

| Method | URI                       | Akses        | Keterangan                         |
|--------|---------------------------|--------------|------------------------------------|
| GET    | `/login`                  | tamu         | form login                         |
| POST   | `/login`                  | tamu         | throttle 5 per menit               |
| POST   | `/logout`                 | login        |                                    |
| GET    | `/equipment`              | login        | halaman daftar (data dari API)     |
| GET    | `/equipment/create`       | admin        | form tambah                        |
| GET    | `/equipment/{id}/edit`    | login        | form ubah (viewer: mode baca saja) |
| GET    | `/api/equipment`          | login        | daftar peralatan, dengan filter (JSON) |
| POST   | `/api/equipment`          | admin        | tambah (JSON)                      |
| PUT    | `/api/equipment/{id}`     | admin        | ubah (JSON)                        |
| DELETE | `/api/equipment/{id}`     | admin        | hapus (JSON)                       |

Penegakan hak akses ada di backend (middleware `can:` pada POST/PUT/DELETE), tidak hanya di tampilan. Viewer yang membuka `/equipment/{id}/edit` mendapat halaman baca saja (200), dengan field nama, kategori, dan status yang `readonly`/`disabled`, tanpa field kode dan tanpa tombol simpan.

## Aturan kode peralatan

| Peran  | Daftar dan API | Form tambah | Form ubah | Pencarian                 |
|--------|----------------|-------------|-----------|---------------------------|
| admin  | `code` ada     | wajib, unik | terkunci (readonly, dengan hint). Kode berbeda ditolak 422 | kode dan nama |
| viewer | `code` tidak dikirim (kunci tidak ada di JSON) | - | field kode tidak dirender | nama saja |

- Kode diberikan di `EquipmentResource` (`app/Http/Resources/EquipmentResource.php`) sesuai policy `viewCode`. Key `code` dihilangkan, bukan dikirim sebagai `null`.
- Viewer tidak mencari berdasarkan kode. Jika kode ikut dicocokkan, hasil pencarian bisa dipakai untuk menebak kode yang tidak boleh dilihat.
- Di form ubah, admin melihat kode yang terkunci. Backend menolak kode yang berbeda dari kode saat ini (422, `errors.code`: "Kode peralatan tidak dapat diubah."). Kode yang sama tetap diterima, sehingga form yang mengirim ulang nilai kode tetap berhasil.

### Parameter daftar `GET /api/equipment`

| Parameter     | Nilai                              | Keterangan                                                        |
|---------------|------------------------------------|-------------------------------------------------------------------|
| `search`      | teks, maks. 100 karakter           | Mencari di nama (tidak membedakan huruf besar/kecil). Admin juga dicocokkan dengan kode. Spasi di awal/akhir diabaikan. |
| `category_id` | bilangan bulat > 0                 | Hanya peralatan dengan kategori tersebut.                         |
| `status`      | `all` (default), `active`, `inactive` | Filter status aktif/nonaktif.                                  |
| `page`        | bilangan bulat ≥ 1                 | Halaman, 20 item per halaman.                                     |

Parameter boleh kosong (`?search=&category_id=&status=` sama dengan tanpa filter). Nilai tidak valid menghasilkan 422 `VALIDATION_FAILED`. Filter digabung dengan AND. `meta.total` menghitung hasil setelah filter. `meta.total_unfiltered` menghitung semua peralatan, sehingga klien bisa membedakan "belum ada data" dari "tidak ada hasil untuk filter ini". `meta.stats` berisi ringkasan tanpa filter: `total`, `active`, `inactive`, dan `categories`.

Untuk menulis data, pakai endpoint `/api/equipment`. Endpoint ini memakai sesi login (cookie) dan CSRF token, bukan token API.

## Mencoba API dengan curl

Contoh di bawah sudah dijalankan terhadap server lokal dengan SQLite (lihat bagian "Status verifikasi"). Ganti `BASE` jika port atau host berbeda.

```bash
BASE=http://127.0.0.1:8000
JAR=/tmp/ddms-viewer.txt     # cookie jar sementara; hapus setelah dipakai
```

**1. Tamu (belum login) ditolak dengan 401**

```bash
curl -s -o /dev/null -w "%{http_code}\n" "$BASE/api/equipment" -H "Accept: application/json"
# 401
```

**2. Login.** Ambil `_token` dari form login, lalu kirim bersama email dan password. Cookie sesi disimpan di `$JAR`.

```bash
TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$BASE/login" | grep -o 'name="_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')

curl -s -c "$JAR" -b "$JAR" -X POST "$BASE/login" \
  --data-urlencode "_token=$TOKEN" \
  --data-urlencode "email=viewer@example.test" \
  --data-urlencode "password=password" \
  -o /dev/null -w "%{http_code}\n"
# 302 (redirect ke /) berarti login berhasil
```

**3. Daftar peralatan (viewer, 200)**

```bash
curl -s -b "$JAR" "$BASE/api/equipment" -H "Accept: application/json"
```

Contoh respons. Viewer tidak menerima kolom `code`. Admin menerima `code` di setiap item.

```json
{
  "success": true,
  "message": "Daftar peralatan berhasil dimuat.",
  "data": [
    {"id": 1, "name": "Laptop Kerja 14 inci",
     "category": {"id": 1, "name": "Elektronik"}, "is_active": true}
  ],
  "meta": {"current_page": 1, "last_page": 1, "per_page": 20, "total": 8, "total_unfiltered": 8,
           "stats": {"total": 8, "active": 5, "inactive": 3, "categories": 3}}
}
```

**3b. Cari dan filter (viewer, 200)**

Kirim semua parameter sekaligus, termasuk yang kosong, atau hanya yang dibutuhkan:

```bash
curl -s -b "$JAR" "$BASE/api/equipment?search=laptop&category_id=1&status=active" -H "Accept: application/json"
```

Contoh respons (data seed, sesuai hasil uji lokal):

```json
{
  "success": true,
  "message": "Daftar peralatan berhasil dimuat.",
  "data": [
    {"id": 1, "name": "Laptop Kerja 14 inci",
     "category": {"id": 1, "name": "Elektronik"}, "is_active": true}
  ],
  "meta": {"current_page": 1, "last_page": 1, "per_page": 20, "total": 1, "total_unfiltered": 8,
           "stats": {"total": 8, "active": 5, "inactive": 3, "categories": 3}}
}
```

Nilai tidak valid, misalnya `?status=bogus`, menghasilkan 422 dengan `"code": "VALIDATION_FAILED"` dan `errors.status`.

**4. Tambah data (viewer, 403)**

Write memerlukan header `X-CSRF-TOKEN`. Nilainya diambil dari `<meta name="csrf-token">` di halaman `/equipment`, bukan dari cookie `XSRF-TOKEN`.

```bash
CSRF=$(curl -s -b "$JAR" -c "$JAR" "$BASE/equipment" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')

curl -s -b "$JAR" -X POST "$BASE/api/equipment" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: $CSRF" \
  -d '{"code":"EQ-901","name":"Gergaji","category_id":1,"is_active":true}'
# 403, code: FORBIDDEN
```

**5. Tambah data (admin, 201)**

Login sebagai admin dengan cara yang sama seperti langkah 2, tetapi pakai jar terpisah dan email `admin@example.test`:

```bash
ADMIN_JAR=/tmp/ddms-admin.txt
TOKEN=$(curl -s -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/login" | grep -o 'name="_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')
curl -s -c "$ADMIN_JAR" -b "$ADMIN_JAR" -X POST "$BASE/login" \
  --data-urlencode "_token=$TOKEN" \
  --data-urlencode "email=admin@example.test" \
  --data-urlencode "password=password" -o /dev/null -w "%{http_code}\n"
CSRF_ADMIN=$(curl -s -b "$ADMIN_JAR" -c "$ADMIN_JAR" "$BASE/equipment" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')

curl -s -b "$ADMIN_JAR" -X POST "$BASE/api/equipment" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: $CSRF_ADMIN" \
  -d '{"code":"EQ-900","name":"Gergaji","category_id":1,"is_active":true}'
# 201
```

**6. Kode duplikat (admin, 422)**

Mengirim lagi `code` yang sama dengan langkah 5 menghasilkan:

```json
{"success": false, "message": "Data tidak valid.", "code": "VALIDATION_FAILED",
 "errors": {"code": ["Kode peralatan sudah dipakai."]}, "requestId": "..."}
```

**7. Ubah tanpa mengganti kode (admin, 200)**

```bash
curl -s -b /tmp/ddms-admin.txt -X PUT "$BASE/api/equipment/<id>" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: $CSRF_ADMIN" \
  -d '{"code":"EQ-900","name":"Gergaji Baru","category_id":1,"is_active":true}'
# 200
```

Mengirim kode yang berbeda dari kode saat ini ditolak dengan 422 (`errors.code`: "Kode peralatan tidak dapat diubah."). Kode tidak berubah di database.

Setelah selesai, hapus cookie jar sementara: `rm -f /tmp/ddms-*.txt`.

## Perintah tes

```bash
php artisan test                                        # semua tes
php artisan test --filter=EquipmentAcceptanceTest       # 3 tes wajib
php artisan test --filter=EquipmentAccessTest           # hak akses dan API
php artisan test --filter=EquipmentSearchFilterTest     # search dan filter API
```

Tes memakai SQLite `:memory:` (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL lokal.

Tes wajib (`tests/Feature/Equipment/EquipmentAcceptanceTest.php`):

1. Viewer tidak bisa mengubah data lewat backend: POST, PUT, dan DELETE mendapat 403, dan database tidak berubah.
2. Admin menambah peralatan dengan kode yang sudah ada: ditolak dengan 422 dan error pada `code`.
3. Admin mengubah peralatan tanpa mengganti kode: berhasil (200).

## Status verifikasi

Yang sudah diverifikasi:

- `php artisan test`: 63 tes lulus, 0 gagal (termasuk 3 tes wajib dan tes kode baru).
- `npm run build` berhasil.
- Alur curl viewer (daftar, search, filter, 422 untuk filter tidak valid, edit readonly 200, POST/PUT/DELETE 403) dijalankan terhadap `php artisan serve` dengan SQLite scratch, bukan database MySQL.
- Screenshot headless Chromium (1440px dan 375px) untuk login, daftar viewer (tanpa kode), daftar admin (dengan kode), sheet filter mobile, dan form ubah (kode terkunci untuk admin, tanpa kode untuk viewer). Tidak ada error JavaScript di console pada alur ini.
- Pemeriksaan teks di halaman viewer: tidak ada "EQP-" di daftar, tidak ada kolom Kode, dan tidak ada field kode di form.

Yang belum diverifikasi:

- Uji manual CRUD di browser, termasuk alur tambah, ubah, dan hapus dari UI.
- Perilaku JavaScript yang belum diuji di browser: urutan respons saat filter cepat berganti, state error (server mati), dan hapus data dari UI.
- Sheet filter mobile: tombol Filter dan tampilan sudah dibuka, tetapi Esc, focus trap, dan Terapkan belum diuji secara interaktif.
- Responsif di ukuran tablet (768–1023px). Hanya desktop (1440px) dan ponsel (375px) yang di-screenshot.

## Catatan

- Kontrak JSON di atas mengikuti implementasi saat ini. Spesifikasi tertulis menyebut field tambahan (`status_label`, `updated_at`, `can`) yang belum ada di respons.
- Bagian catatan penggunaan AI belum diisi.

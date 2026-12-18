# Tes Laravel DDMS — Manajemen Peralatan

Aplikasi sederhana untuk mengelola data peralatan, kategorinya, dan akun penggunanya. Ada dua role sistem dan admin bisa membuat role custom dengan hak terbatas:

- **admin**: mengelola peralatan, kategori (tambah, ubah, hapus), pengguna (tambah, ubah, nonaktifkan, hapus, atur role), dan role beserta hak aksesnya.
- **viewer**: hanya melihat daftar dan detail peralatan serta daftar kategori. Form ubah peralatan tampil dalam mode baca saja. Percobaan ubah data ditolak di backend (403). Viewer tidak melihat kode peralatan sama sekali: kode tidak ada di UI maupun di respons API. Viewer tidak melihat menu Pengguna.

Semua user yang sudah login dapat membuka **Profil** untuk mengubah nama, email, dan password.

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
| admin  | `admin@example.test`  | `password` | peralatan (lihat, tambah, ubah, hapus), kategori, pengguna |
| viewer | `viewer@example.test` | `password` | lihat peralatan dan kategori saja; profil sendiri |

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

## Kategori, pengguna, dan profil (AFO-231)

### Hak akses (RBAC)

Izin (permission) didefinisikan di kode, role disimpan di database:

- `App\Enums\Ability`: daftar izin tetap. Setiap case menjadi Gate (didaftarkan di `AppServiceProvider`) dan di-sync ke tabel `permissions` oleh `RoleSeeder`.
- Tabel `roles` (`slug`, `name`, `is_system`), `permissions`, dan pivot `permission_role`.
- `users.role` menyimpan slug role dan punya foreign key ke `roles.slug`.
- `App\Models\User::hasPermission()` membaca izin dari database. Hasilnya dimuat sekali per instance user (satu request), sehingga perubahan hak berlaku pada request berikutnya.
- Route memakai `can:<izin>` (`category.manage`, `user.manage`, `role.manage`, `equipment.view`), dan `EquipmentPolicy` memakai `equipment.create|update|delete|view_code`.

Hak bawaan role sistem:

| Izin                | Untuk                                        | admin | viewer |
|---------------------|----------------------------------------------|:-----:|:------:|
| `equipment.view`    | melihat daftar dan detail peralatan (halaman dan API) | ya | ya |
| `equipment.create`  | menambah peralatan                           | ya    | 403    |
| `equipment.update`  | mengubah peralatan                           | ya    | 403    |
| `equipment.delete`  | menghapus peralatan                          | ya    | 403    |
| `equipment.view_code` | melihat kode peralatan (UI dan API)        | ya    | tidak  |
| `category.view`    | melihat kategori                              | ya    | ya     |
| `category.manage`  | menambah, mengubah, menghapus kategori        | ya    | 403    |
| `user.manage`      | kelola pengguna (`/users`)                    | ya    | 403    |
| `role.manage`      | kelola role dan hak akses (`/roles`)          | ya    | 403    |

Profil (`/profile`) tidak memerlukan izin: semua user yang sudah login bisa membukanya dan hanya mengubah akunnya sendiri.

Menambah izin baru berarti menambah case di `Ability`, lalu menjalankan `RoleSeeder`. Admin tidak bisa membuat izin baru dari UI.

### Route baru (web, sesi login)

| Method | URI                          | Akses        | Keterangan                  |
|--------|------------------------------|--------------|-----------------------------|
| GET    | `/categories`                | login        | daftar kategori             |
| GET    | `/categories/create`         | admin        | form tambah (viewer: 403)   |
| POST   | `/categories`                | admin        | tambah                      |
| GET    | `/categories/{id}/edit`      | admin        | form ubah                   |
| PUT    | `/categories/{id}`           | admin        | ubah                        |
| DELETE | `/categories/{id}`           | admin        | hapus                       |
| GET    | `/users`                     | admin        | daftar pengguna             |
| GET    | `/users/create`              | admin        | form tambah                 |
| POST   | `/users`                     | admin        | tambah                      |
| GET    | `/users/{id}/edit`           | admin        | form ubah                   |
| PUT    | `/users/{id}`                | admin        | ubah                        |
| DELETE | `/users/{id}`                | admin        | hapus                       |
| GET    | `/profile`                   | login        | profil sendiri              |
| PUT    | `/profile`                   | login        | ubah nama dan email         |
| PUT    | `/profile/password`          | login        | ganti password              |

Halaman ini memakai form biasa (POST/PUT/DELETE dengan `@csrf`). Error validasi dikembalikan ke form, dan aturan bisnis yang gagal ditampilkan sebagai pesan di halaman.

### Kategori (`/categories`)

- Nama wajib, maksimal 100 karakter, dan unik (setelah spasi di awal dan akhir dibuang).
- Kategori yang masih dipakai peralatan tidak bisa dihapus. Halaman menampilkan jumlah peralatan yang memakainya. Foreign key `restrictOnDelete` di database tetap menjadi penjaga terakhir.

### Role dan hak akses (`/roles`, `role.manage`)

- Admin bisa menambah role, mengubah nama dan hak akses, serta menghapus role. Kode role (`slug`) dibuat dari nama saat role dibuat dan tidak berubah.
- Hak dipilih dari daftar izin tetap. Nilai di luar daftar ditolak di server.
- Aturan di `App\Services\RoleService` dan `App\Services\AdminAccessGuard`:
  - Role sistem (`admin`, `viewer`) tidak bisa dihapus.
  - Role yang masih dipakai pengguna tidak bisa dihapus. Pindahkan pengguna itu dulu. Foreign key di database juga menolaknya.
  - Role `admin` selalu memiliki `user.manage` dan `role.manage`. Di form, dua hak ini terkunci.
  - Setelah role atau akun diubah, harus tetap ada minimal satu user aktif yang memegang kedua izin tersebut. Pengecekan dilakukan di dalam transaksi setelah tulis, dengan `lockForUpdate`.
- Pengguna yang login sebagai role custom hanya mendapat hak yang dicentang. Contoh: role dengan `equipment.view` saja bisa membuka `/equipment` dan API daftar, tetapi mendapat 403 untuk tambah, ubah, hapus, halaman `/categories`, dan `/users`.
- `RoleSeeder` (`php artisan db:seed --class=RoleSeeder`) idempotent. Re-run tidak mencabut perubahan hak yang dibuat admin. Role `admin` selalu mendapat dua hak inti, sehingga seeder tidak bisa mengunci admin.

### Pengguna (`/users`, `user.manage`)

- Admin bisa menambah pengguna (dengan password awal, minimal 8 karakter), mengubah nama, email, role, dan status aktif, serta menghapus pengguna. Dropdown role diambil dari tabel `roles`, jadi role custom ikut muncul.
- Pengguna nonaktif tidak bisa login. Sesi yang sudah berjalan diakhiri pada request berikutnya (`EnsureUserIsActive`).
- Aturan akun di `App\Services\UserAccountService`:
  - Admin tidak bisa menghapus, menonaktifkan, atau menurunkan role akunnya sendiri.
  - Minimal harus ada satu user aktif dengan akses kelola pengguna dan role (lihat bagian Role di atas). Pengecekan berjalan dalam transaksi dengan `lockForUpdate`, sehingga dua admin yang bertindak bersamaan tidak bisa sama-sama menghapus admin terakhir.
- Mengatur password pengguna lain belum tersedia (lihat "Belum selesai").

### Profil (`/profile`, semua role)

- Ubah nama dan email. Email harus unik di antara akun.
- Ganti password: wajib password lama (diperiksa di server), konfirmasi yang sama, minimal 8 karakter, dan berbeda dari password lama.
- Setelah password diganti, sesi di perangkat lain untuk akun itu diakhiri (`AuthenticateSession`). Sesi saat ini tetap aktif.

### Migrasi

`2026_12_18_000001_add_is_active_to_users_table` menambahkan `users.is_active` (boolean, default `true`). Perubahan ini aditif: akun yang sudah ada tetap aktif. Rollback hanya menghapus kolom itu.

`2026_12_18_000002_create_roles_and_permissions_tables` membuat `roles`, `permissions`, dan `permission_role`, lalu mengisi role sistem `admin` dan `viewer` dengan hak bawaannya. Daftar izin di migrasi ditulis literal, tidak mengimpor kode aplikasi. Rollback menghapus ketiga tabel itu.

`2026_12_18_000003_link_users_to_roles` mengubah `users.role` dari enum menjadi string dengan foreign key ke `roles.slug`. Nilai `admin` dan `viewer` tidak berubah, jadi akun lama tidak perlu diubah. Rollback ditolak jika masih ada user di role custom. Pindahkan mereka dulu: memindahkannya diam-diam ke `viewer` akan mencabut akses tanpa pemberitahuan.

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

- `php artisan test`: 135 tes lulus, 0 gagal. Termasuk 3 tes wajib (`EquipmentAcceptanceTest`, assertion tidak berubah) dan tes untuk kategori, profil, pengguna, RBAC, dan role (`tests/Feature/Roles`).
- Migrasi maju, rollback satu langkah, dan migrasi ulang berhasil. `migrate:fresh --seed` berhasil, dan seeder bisa dijalankan ulang tanpa duplikasi. Semua dijalankan di SQLite scratch, bukan database MySQL.
- `npm run build` berhasil.
- Migrasi role diuji dengan data lama (admin 1 akun, viewer 2 akun, 1 nonaktif) di SQLite dan MySQL 9.7 (database scratch yang dibuat dan dihapus saat tes). Setelah migrasi, role dan hak bawaan ada, pemetaan akun tidak berubah, FK menolak role yang tidak ada, rollback berhasil, dan migrasi ulang berhasil.
- `migrate:fresh --seed` di SQLite kosong berhasil. Menjalankan seeder dua kali tidak menambah baris.
- Alur curl viewer (daftar, search, filter, 422 untuk filter tidak valid, edit readonly 200, POST/PUT/DELETE 403) dijalankan terhadap `php artisan serve` dengan SQLite scratch, bukan database MySQL.
- Screenshot headless Chromium (1440px dan 375px) untuk login, daftar viewer (tanpa kode), daftar admin (dengan kode), sheet filter mobile, dan form ubah (kode terkunci untuk admin, tanpa kode untuk viewer). Tidak ada error JavaScript di console pada alur ini.
- Pemeriksaan teks di halaman viewer: tidak ada "EQP-" di daftar, tidak ada kolom Kode, dan tidak ada field kode di form.

Yang belum diverifikasi:

- Halaman kategori, pengguna, dan profil belum diuji di browser (screenshot atau klik manual). Tes fitur mencakup HTTP, status 403, validasi, dan aturan bisnis, tetapi tidak mencakup tampilan.
- Admin belum bisa mengatur ulang password pengguna lain. Hanya password awal saat membuat akun dan penggantian password oleh pengguna sendiri.
- Uji manual CRUD di browser, termasuk alur tambah, ubah, dan hapus dari UI.
- Perilaku JavaScript yang belum diuji di browser: urutan respons saat filter cepat berganti, state error (server mati), dan hapus data dari UI.
- Sheet filter mobile: tombol Filter dan tampilan sudah dibuka, tetapi Esc, focus trap, dan Terapkan belum diuji secara interaktif.
- Responsif di ukuran tablet (768–1023px). Hanya desktop (1440px) dan ponsel (375px) yang di-screenshot.

## Catatan

- Kontrak JSON di atas mengikuti implementasi saat ini. Spesifikasi tertulis menyebut field tambahan (`status_label`, `updated_at`, `can`) yang belum ada di respons.
- Bagian catatan penggunaan AI belum diisi.

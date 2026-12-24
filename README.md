# FlipPlay — Platform Streaming & Katalog Konten (Laravel REST API + Frontend JS)

**FlipPlay** adalah aplikasi web katalog dan pengelolaan konten (Anime, Manga, Movie, Light Novel) yang mengintegrasikan **Frontend JavaScript Murni** dengan **Backend REST API Laravel 12**, autentikasi **JWT**, otorisasi berbasis role (**RBAC**), **Creator Studio**, serta **File Upload** ke public storage.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.2, Laravel 12, MySQL (Laragon), `php-open-source-saver/jwt-auth`
- **Frontend**: HTML5, Tailwind CSS (CDN), JavaScript (ES6+ Fetch API)
- **Pengujian & Dokumentasi**: PHPUnit, Postman Collection

---

## Struktur Folder

```text
flipplay-api/                   # Backend Laravel 12 REST API (Repo GitHub ini)
├── app/Http/Controllers/       # AuthController, MediaController, UserCollectionController
├── app/Http/Middleware/        # CheckRole (RBAC)
├── app/Http/Requests/          # RegisterRequest, LoginRequest, StoreMediaRequest
├── app/Http/Resources/         # MediaResource, UserResource
├── database/migrations/        # Skema users, media, media_user, role, file_path
├── database/seeders/           # CreatorSeeder, DatabaseSeeder
├── routes/api.php              # Public, Protected (auth:api), & Creator Studio routes
├── .env.example                # Template konfigurasi environment backend
├── FlipPlay_API.postman_collection.json
└── README.md
```

---

## Cara Instalasi & Menjalankan Project

### 1. Menjalankan Backend (`flipplay-api`)
1. Pastikan **Laragon** sudah menyala (`Start All`) dan MySQL aktif di port `3306`.
2. Buat database MySQL bernama `flipplay_db`.
3. Siapkan dependensi dan environment:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan jwt:secret
   ```
4. Sesuaikan koneksi database di `.env` (`DB_DATABASE=flipplay_db`, `DB_USERNAME=root`, `DB_PASSWORD=`).
5. Jalankan migration, seeder, dan storage link:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
6. Jalankan server Laravel:
   ```bash
   php artisan serve
   ```
   Backend akan berjalan di `http://127.0.0.1:8000`.

### 2. Menjalankan Frontend
1. Pastikan konfigurasi `API_BASE_URL` di `api.js` (folder frontend) mengarah ke `http://127.0.0.1:8000/api`.
2. Buka `index.html` menggunakan **VS Code Live Server** (atau web server Laragon).

---

## Akun Demo (Hasil Seeder)

| Role | Email | Password | Hak Akses |
|---|---|---|---|
| **User** | `dikyhabib13@gmail.com` | `123456789` | Lihat katalog, profil, dan kelola koleksi pribadi. Ditolak (`403`) di Creator Studio. |
| **Creator** | `creator@flipplay.id` | `password123` | Seluruh fitur User + akses penuh **Creator Studio** (Tambah, Edit, Hapus konten & Upload gambar). |

---

## Dokumentasi Endpoint API

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| `POST` | `/api/auth/register` | Tidak | Public | Mendaftarkan akun baru (role otomatis `user`) |
| `POST` | `/api/auth/login` | Tidak | Public | Login dan mengembalikan token JWT |
| `GET` | `/api/auth/me` | Ya (Bearer) | User / Creator | Menampilkan profil pengguna yang sedang login |
| `POST` | `/api/auth/logout` | Ya (Bearer) | User / Creator | Mengakhiri sesi dan mem-blacklist token JWT |
| `GET` | `/api/media` | Tidak | Public | Mengambil katalog media (mendukung `?search=` dan `?page=`) |
| `GET` | `/api/media/{media}` | Tidak | Public | Detail satu media beserta daftar user pemilik koleksi |
| `GET` | `/api/users/{user}/collection` | Ya (Bearer) | User / Creator | Melihat daftar koleksi media milik pengguna |
| `POST` | `/api/users/{user}/collection` | Ya (Bearer) | User / Creator | Menambahkan media ke koleksi pengguna (`409` jika duplikat) |
| `DELETE` | `/api/users/{user}/collection/{media}` | Ya (Bearer) | User / Creator | Menghapus media dari koleksi pengguna |
| `GET` | `/api/creator/media` | Ya (Bearer) | **Creator** | Daftar konten di Creator Studio |
| `POST` | `/api/creator/media` | Ya (Bearer) | **Creator** | Tambah konten baru + upload thumbnail (`form-data`) |
| `PATCH` / `POST` (`_method=PATCH`) | `/api/creator/media/{media}` | Ya (Bearer) | **Creator** | Ubah data konten / ganti thumbnail (`form-data`) |
| `DELETE` | `/api/creator/media/{media}` | Ya (Bearer) | **Creator** | Hapus konten beserta file gambarnya dari storage |

---

## Pengujian Postman
Import file `FlipPlay_API.postman_collection.json` ke aplikasi Postman untuk menguji seluruh skenario *Happy Path* (`200`, `201`) dan *Failure Path* (`401`, `403`, `404`, `409`, `422`).

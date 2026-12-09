# SIAP PKL — Dinas Perumahan dan Kawasan Permukiman Kota Samarinda

**SIAP PKL** Sistem Informasi Administrasi dan Pendaftaran Praktik Kerja lapangan adalah aplikasi web untuk membantu siswa SMK dan Mahasiswa mendaftar PKL di **Dinas Perumahan dan Kawasan Permukiman (Disperkim) Kota Samarinda**, mulai dari memilih bidang, mengisi data dan tanggal PKL, isi berkas persyaratan, hingga proses verifikasi, penerimaan, pemindahan antarbidang, megelolal kuota, audit log, dan pelaporan.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.3+, Laravel 13 (`^13.17`), Laravel Socialite (`^5.33`)
- **Frontend**: Blade Templates, Tailwind CSS v4, Vite 8, Vanilla JavaScript
- **Database**: MySQL (`siap_pkl`)

---

## Cara Instalasi dan Menjalankan Aplikasi

1. **Clone repository** dan masuk ke folder project:

    ```bash
    git clone <url-repository-anda>
    cd siap-pkl-nama-panggilan
    ```

2. **Install dependensi PHP dan JavaScript**:

    ```bash
    composer install
    npm install
    ```

3. **Siapkan file environment (`.env`)**:

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

    Sesuaikan konfigurasi database MySQL pada file `.env`:

    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=siap_pkl
    DB_USERNAME=root
    DB_PASSWORD=
    ```

4. **Konfigurasi Google OAuth (Login Peserta PKL)**:
   Buat OAuth 2.0 Client ID pada Google Cloud Console dengan Authorized Redirect URI:

    ```text
    http://localhost:8000/auth/google/callback
    ```

    Lalu isi pada file `.env`:

    ```env
    GOOGLE_CLIENT_ID=your-google-client-id
    GOOGLE_CLIENT_SECRET=your-google-client-secret
    GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
    ```

5. **Buat database MySQL `siap_pkl`**, lalu jalankan migrasi & seeder awal:

    ```bash
    php artisan migrate --seed
    ```

6. **Build aset frontend**:

    ```bash
    npm run build
    ```

    _(Atau jalankan `npm run dev` selama pengembangan lokal)._

7. **Jalankan server aplikasi**:
    ```bash
    php artisan serve
    ```
    Akses aplikasi di browser melalui `http://localhost:8000`.

---

## Akun Bawaan Seeder

Seeder `AdminSeeder` menginisialisasi dua akun internal untuk login di **`/admin/login`**:

| Peran          | Username        | Password       | Halaman Login  |
| :------------- | :-------------- | :------------- | :------------- |
| Super Admin    | `superadmin`    | `Password123!` | `/admin/login` |
| Admin Instansi | `admininstansi` | `Password123!` | `/admin/login` |

Sedangkan **Peserta PKL (Siswa SMK / Mahasiswa)** masuk melalui **`/login`** menggunakan tombol **Masuk dengan Akun Google**.

## Melakukan test

```bash
php artisan test
```

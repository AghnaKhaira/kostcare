<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Menjalankan KostCare

### Persiapan

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`
- Composer
- Node.js dan npm
- MySQL, misalnya dari XAMPP

### Setup lokal

1. Buat database bernama `kostcare_db` melalui phpMyAdmin. Tidak perlu membuat tabel; migrasi akan membuatnya.
2. Clone repo dan masuk ke folder project:

	```powershell
	git clone https://github.com/USERNAME/kostcare.git
	cd kostcare
	```

3. Install dependency dan siapkan konfigurasi lokal:

	```powershell
	composer install
	Copy-Item .env.example .env
	php artisan key:generate
	```

4. Pastikan pengaturan database di `.env` sesuai MySQL lokal. Nilai awalnya memakai host `127.0.0.1`, port `3306`, database `kostcare_db`, username `root`, dan password kosong.
5. Buat tabel dan data awal, lalu build aset:

	```powershell
	php artisan migrate --seed
	npm install
	npm run build
	```

6. Jalankan aplikasi:

	```powershell
	php artisan serve
	```

Buka `http://127.0.0.1:8000`. Seeder membuat akun admin demo `admin@kostcare.com` dengan password `password`; ganti password tersebut sebelum aplikasi digunakan secara publik.

Setelah pesanan berstatus selesai, Customer dapat mengirim rating 1–5 bintang dan komentar opsional dari dashboard. Dashboard Admin menampilkan rating tersebut serta foto sebelum/sesudah yang diunggah Cleaner.

## Modul Cleaner

Cleaner masuk melalui `/cleaner/login`. Akun Cleaner memakai `users` dengan `role=cleaner` dan profil aktif pada `cleaners`. Registrasi hanya mengaktifkan akun setelah Cleaner menerima perjanjian versi yang ditampilkan. Admin menugaskan order dari dashboard; status tugas mengikuti `menunggu` -> `dikerjakan` -> `selesai`. Status `orders` tetap dikelola Admin agar proses poin Customer tetap berjalan melalui alur yang sudah ada.

Belum memiliki akun? Dari halaman login Cleaner pilih **Daftar sebagai Cleaner**, atau buka `/cleaner/register`. Registrasi meminta nama, email, nomor telepon, password minimal 12 karakter, dan persetujuan Perjanjian Kerja Sama. Cleaner dapat membuka kembali perjanjian melalui menu **Perjanjian**.

Menu Cleaner menyediakan laporan kendala, informasi layanan, checklist bahan/peralatan, riwayat honor, dan dompet. Laporan kendala tidak membatalkan pesanan otomatis; tindak lanjut Admin dan perubahan status penugasan dicatat. Harga, pembagian honor, dan ketentuan perjanjian disimpan sebagai snapshot agar perubahan kebijakan tidak mengubah order maupun persetujuan lama.

Honor masuk sebagai saldo tertunda setelah tugas selesai. Admin memverifikasi honor sebelum saldo tersedia. Pengajuan pencairan manual mencadangkan saldo sampai diproses; Admin hanya menandai pembayaran `paid` setelah transfer dilakukan. Nomor rekening/e-wallet tersamarkan pada halaman Cleaner.

### Akun Cleaner lokal

Isi `CLEANER_TEST_NAME`, `CLEANER_TEST_EMAIL`, `CLEANER_TEST_PHONE`, dan `CLEANER_TEST_PASSWORD` di `.env` lokal. Password harus minimal 12 karakter. Kemudian jalankan:

```powershell
php artisan db:seed --class=CleanerTestSeeder
```

Seeder hanya berjalan pada environment `local` atau `testing`, tidak menyediakan kredensial bawaan, dan tidak mengubah akun non-Cleaner yang sudah menggunakan email tersebut. Jangan commit `.env` atau membagikan password.

### REST API

API menggunakan bearer token Laravel Sanctum. Login Cleaner melalui `POST /api/cleaner/auth/login`; login Admin melalui `POST /api/admin/auth/login`. Keduanya menerima JSON `email` dan `password`; kirim token sebagai `Authorization: Bearer <token>`. Endpoint Admin memerlukan token milik model Admin, bukan token Cleaner.

| Method | Endpoint | Kegunaan |
| --- | --- | --- |
| `POST` | `/api/cleaner/auth/login` | Login dan memperoleh token |
| `POST` | `/api/cleaner/auth/logout` | Mencabut token aktif |
| `GET` | `/api/cleaner/profile` | Profil Cleaner |
| `GET` | `/api/cleaner/tasks` | Daftar tugas; filter opsional `?status=menunggu` |
| `GET` | `/api/cleaner/tasks/{assignment}` | Detail tugas |
| `PATCH` | `/api/cleaner/tasks/{assignment}/status` | Memulai atau menyelesaikan tugas |
| `POST` | `/api/cleaner/tasks/{assignment}/photos` | Upload foto `photo` dengan `photo_type=before` atau `after` |
| `GET` | `/api/cleaner/tasks/{assignment}/photos/{photo}` | Melihat foto privat |
| `GET` | `/api/cleaner/tasks/{assignment}/history` | Riwayat perubahan status |
| `GET` | `/api/cleaner/history` | Riwayat tugas |
| `GET` | `/api/cleaner/honorariums` | Honor milik Cleaner |
| `GET` | `/api/cleaner/profile/agreement` | Perjanjian yang disetujui Cleaner |
| `POST` | `/api/cleaner/tasks/{assignment}/issues` | Membuat laporan kendala; multipart foto bukti opsional |
| `GET` | `/api/cleaner/issues` | Laporan kendala milik Cleaner |
| `GET` | `/api/cleaner/services` | Harga, estimasi honor, bahan, dan peralatan layanan aktif |
| `GET` | `/api/cleaner/tasks/{assignment}/inventory` | Checklist bahan/peralatan tugas |
| `PATCH` | `/api/cleaner/tasks/{assignment}/inventory/{usage}` | Memperbarui checklist tugas sendiri |
| `GET` | `/api/cleaner/wallet` | Saldo, rekening tersamarkan, dan transaksi |
| `POST` | `/api/cleaner/payout-accounts` | Menambahkan rekening bank/e-wallet |
| `POST` | `/api/cleaner/withdrawals` | Mengajukan pencairan saldo tersedia |
| `POST` | `/api/admin/auth/logout` | Mencabut token Admin aktif |
| `GET` | `/api/admin/cleaner/issues` | Melihat dan menindaklanjuti laporan kendala |
| `GET` | `/api/admin/cleaner/inventory` | Mengelola bahan, peralatan, dan laporan kekurangan |
| `GET` | `/api/admin/cleaner/finance` | Kebijakan, honor tertunda, dan pencairan aktif/riwayat |
| `PUT` | `/api/admin/cleaner/finance/settings` | Mengubah pembagian honor dan jadwal rekap mingguan |
| `PATCH` | `/api/admin/cleaner/finance/honorariums/{honorarium}/verify` | Memverifikasi honor dan mengkreditkan wallet satu kali |
| `PATCH` | `/api/admin/cleaner/finance/withdrawals/{withdrawal}` | Memproses atau menolak pencairan |

Endpoint laporan, tugas, bukti foto, wallet, dan rekening membatasi data ke Cleaner terautentikasi. Gunakan hanya migrasi tambahan dengan `php artisan migrate` setelah backup database; jangan gunakan `migrate:fresh` atau `db:wipe` pada data yang sudah ada. Jalankan pengujian dengan `php artisan test`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# CargoTrace

Platform tracking shipment berbasis Laravel + MySQL. Mendukung siklus hidup shipment, riwayat tracking, estimasi waktu tiba (ETA), penanganan exception, laporan, dan REST API dengan Sanctum.

## Fitur
- Manajemen shipment (buat, lihat, ubah status) beserta riwayat tracking
- ETA yang dapat dikonfigurasi
- Penanganan exception shipment
- Dashboard dan laporan
- Integrasi API eksternal (cuaca dan kurs mata uang)
- Role-based access (...sebutkan role-nya)
- REST API dengan autentikasi Laravel Sanctum

## Teknologi
Laravel, Laravel Breeze, Laravel Sanctum, MySQL, Blade, Tailwind CSS, Vite

## Instalasi
```bash
git clone https://github.com/salia40/cargotrace.git
cd cargotrace
composer install
copy .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`, lalu:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Aplikasi berjalan di http://127.0.0.1:8000

## Akun Demo
| Role | Email | Password |
|------|-------|----------|
| ... | ... | ... |

## Dokumentasi
- ERD dan arsitektur: folder [`docs`](docs)
- Koleksi Postman: folder [`postman`](postman)

## Testing
```bash
php artisan test
```

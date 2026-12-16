# Jaguar Trans Medan

Sistem Informasi Perawatan Armada untuk PT. Jaguar Trans Indonesia Medan.

## Persyaratan

- PHP 8.5+
- Composer
- Node.js dan npm
- SQLite

## Menjalankan Project

```powershell
composer install
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Project tersedia di `http://127.0.0.1:8000`.

## Akun Demo

- Admin armada: `admin@jaguar.test`
- Manajemen: `manajemen@jaguar.test`
- Password: `password`

## API

Endpoint backend menggunakan prefix `/api/v1`.

## Pengujian

```powershell
php artisan test --compact
```

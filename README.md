# LPP Analisis — Modular Structure

Versi refactor dari `analisis.php` + `api/api.php` ke arsitektur modular.

## Struktur File

```
php_dashboard/
├── analisis.php                        ← HTML bersih, tanpa inline JS
│
├── api/
│   ├── api.php                         ← Entry point + routing
│   ├── Router.php                      ← Simple PHP router class
│   └── controllers/
│       ├── MasterDataController.php    ← GET getMasterData
│       └── InventoryController.php     ← POST getData
│
└── assets/
    └── js/
        └── analisis/
            ├── app.js        ← Entry point, init + event listeners
            ├── api.js        ← Semua fetch ke backend lewat sini
            ├── filters.js    ← State filter, populate dropdown, reloadPeriode
            ├── table.js      ← Render tabel + client-side sort
            ├── columns.js    ← Panel column selection + toggle collapse
            ├── export.js     ← Export ke Excel via export.php
            └── ui.js         ← Loading, error, toast, reset view
```

## Cara Deploy

1. **Copy** semua file ke folder yang sesuai di `php_dashboard/`
2. `analisis.php` → `php_dashboard/analisis.php` (replace yang lama)
3. `api/api.php` → `php_dashboard/api/api.php` (replace yang lama)
4. `api/Router.php` → `php_dashboard/api/Router.php` (file baru)
5. `api/controllers/` → `php_dashboard/api/controllers/` (folder baru)
6. `assets/js/analisis/` → `php_dashboard/assets/js/analisis/` (folder baru)

## Catatan Penting

- JS modules pakai **ES6 native import/export** — `<script type="module">`
- Tidak perlu bundler (webpack/vite), langsung jalan di browser modern + XAMPP
- `includes/config.php` dan `includes/header.php` tidak diubah sama sekali
- LIMIT 1000 baris masih hardcoded di `InventoryController.php` — ubah jika perlu

## Menambah Fitur Baru

### Tambah endpoint API baru:
1. Buat controller baru di `api/controllers/`
2. `require_once` di `api/api.php`
3. Tambah route: `$router->get('namaAction', fn() => $ctrl->method())`

### Tambah JS feature baru:
1. Buat file baru di `assets/js/analisis/namafitur.js`
2. Export fungsinya
3. Import di `app.js`

## Bug yang Diperbaiki

- `resetFilters()` lama tidak reset `bopbtk_periode` — sudah fix di `filters.js`
- Column selection tidak diwhitelist di backend — sudah fix di `InventoryController.php`
- Event listener tidak terdaftar secara modular — sudah semua di `app.js`

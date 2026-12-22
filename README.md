# IT Assets Management

Aplikasi web manajemen aset IT untuk mencatat item, transaksi mutasi, jadwal dan form maintenance, QR label, dashboard, serta report dan ekspor XLSX. Dibangun dengan Laravel 13, Inertia.js v3, React 19, TypeScript, Tailwind CSS v4, dan SQLite.

## Fitur Utama

- **Autentikasi & keamanan**: login username/email, logout, ganti password, sesi 30 menit, lockout 15 menit setelah 5 kali gagal login, akun nonaktif diblokir, otorisasi role di server, dan audit log.
- **Master data**: Category, Brand, Warna, Departemen, Lokasi, Vendor, Afiliasi, dan Pengguna beserta relasinya.
- **Item Group & Item**: CRUD item group dan unit aset, kode otomatis format lama (`ITM-MKIT...`), status `Available`/`Used`/`Perbaikan`/`Dimusnahkan`, pemusnahan dengan alasan, serta check-and-create QR dan halaman cetak label.
- **Mutasi**: serah terima, pindah pengguna, pengembalian sebagian/semua, multi-item per transaksi, edit dengan alasan, pembatalan, dan perlindungan dari pemegang ganda.
- **QR scan**: `/scan/{kode}` mengarahkan pengguna ke detail item setelah login.
- **Dashboard**: ringkasan status aset, grafik per kategori dan afiliasi, progres maintenance triwulan berjalan, jadwal terlambat, dan mutasi terakhir.
- **Report & History**: report by Item, User, Vendor, Category, Afiliasi, History by Item, History by User, serta Report Realisasi Maintenance, lengkap dengan filter, pencarian, sort, pagination, dan ekspor XLSX.
- **Maintenance**: jadwal massal per triwulan/lokasi, list maintenance, form A–E dengan checklist hardware & OS preparation, draf, submit, kunci form, dan buka ulang oleh Admin.
- **Migrasi data lama**: perintah `itam:import` untuk mengimpor data JSON secara atomik, menormalisasi vendor `NO NAME`, mempertahankan kode/QR, dan menampilkan rekonsiliasi jumlah data.

## Peran Pengguna

| Fitur | Admin IT | Teknisi | Viewer |
| --- | :---: | :---: | :---: |
| Dashboard, lihat Item Group/Item/Mutasi, lihat Report & Realisasi | ✓ | ✓ | ✓ |
| Export daftar item dan mutasi | ✓ | ✓ | ✓ |
| Export Report & Report Realisasi | ✓ | - | ✓ |
| Tambah Mutasi | ✓ | ✓ | - |
| Kelola Item Group & Item (tambah/edit/hapus/QR) | ✓ | - | - |
| Edit/batal/kembalikan Mutasi | ✓ | - | - |
| Lihat Master & Pengguna | ✓ | ✓ | - |
| Kelola Master, Pengguna, dan Akun Login | ✓ | - | - |
| Jadwal, List, dan Form Maintenance (draf/submit) | ✓ | ✓ | - |
| Buat/edit jadwal maintenance & buka ulang form | ✓ | - | - |

## Teknologi

- PHP 8.3+ / Laravel 13
- Inertia.js v3 + React 19 + TypeScript
- Tailwind CSS v4 + Vite
- SQLite (default pengembangan; konfigurasi database ada di `.env`)
- Laravel Excel (`maatwebsite/excel`) dan Simple-QRCode (`simplesoftwareio/simple-qrcode`)
- Pest untuk pengujian

## Kebutuhan Sistem

- PHP 8.3 atau lebih baru beserta ekstensi standar Laravel (termasuk `pdo_sqlite` untuk default SQLite)
- Composer 2
- Node.js 20+ dan npm
- Git

## Instalasi

Jalankan dari root proyek:

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build
```

Atau gunakan script bawaan untuk instalasi dasar (belum termasuk seeding data contoh):

```bash
composer run setup
php artisan db:seed
```

Konfigurasi penting di `.env`:

```dotenv
APP_NAME="IT Assets Management"
DB_CONNECTION=sqlite
SESSION_DRIVER=database
SESSION_LIFETIME=30
```

## Menjalankan Aplikasi

Mode pengembangan (server Laravel + Vite sekaligus):

```bash
composer run dev
```

Atau jalankan terpisah di dua terminal:

```bash
php artisan serve
npm run dev
```

Buka `http://localhost:8000`.

### Akun Bawaan Seeder

| Peran | Username | Email | Password |
| --- | --- | --- | --- |
| Admin IT | `admin` | `admin@itam.test` | `password` |
| Teknisi | `teknisi` | `teknisi@itam.test` | `password` |
| Viewer | `viewer` | `viewer@itam.test` | `password` |

Seeder juga mengisi master data, pengguna, item group, aset contoh, mutasi, jadwal, dan form maintenance.

## Migrasi Data Lama

Siapkan file JSON hasil ekspor sistem lama, lalu jalankan:

```bash
php artisan itam:import /path/ke/data-lama.json
```

Opsi nama vendor pengganti untuk data `NO NAME` (default `Tanpa Vendor`):

```bash
php artisan itam:import /path/ke/data-lama.json --vendor-fallback="Tanpa Vendor"
```

Format JSON berupa objek dengan array per entitas:

```json
{
  "departments": [{ "code": "DEP-IT", "name": "Information Technology", "is_active": true }],
  "locations": [{ "code": "LOC-SLA", "name": "Site Sei Lais", "is_active": true }],
  "affiliations": [{ "code": "AFF-MNK", "name": "PT. Menumbar Kaltim", "is_active": true }],
  "categories": [{ "code": "CAT-LAP", "name": "Laptop", "is_active": true }],
  "brands": [{ "code": "BRD-LEN", "name": "Lenovo", "is_active": true }],
  "colors": [{ "code": "CLR-HTM", "name": "Hitam", "is_active": true }],
  "vendors": [{ "name": "PT Sumber Komputer", "contact": "Rina", "phone": "08123456789" }],
  "employees": [
    {
      "nik": "32010001",
      "name": "Andi Wijaya",
      "department_code": "DEP-IT",
      "affiliation_code": "AFF-MNK",
      "location_code": "LOC-SLA",
      "phone": "081200000001",
      "email": "andi@example.test",
      "is_active": true
    }
  ],
  "item_groups": [
    {
      "name": "Laptop Lenovo ThinkPad E14",
      "department_code": "DEP-IT",
      "category_code": "CAT-LAP",
      "brand_code": "BRD-LEN"
    }
  ],
  "items": [
    {
      "code": "ITM-MKIT00110013",
      "name": "ThinkPad E14 Gen 5",
      "item_group_name": "Laptop Lenovo ThinkPad E14",
      "vendor_name": "NO NAME",
      "color_code": "CLR-HTM",
      "purchase_date": "20/02/2024",
      "specification": "Core i5 16GB 512GB SSD",
      "price": "Rp 10.000.000",
      "quality": "Baik",
      "status": "Available",
      "has_qr": true
    }
  ],
  "mutations": [
    {
      "transaction_no": "TRX-OLD-001",
      "item_code": "ITM-MKIT00110013",
      "employee_nik": "32010001",
      "type": "serah terima",
      "mutation_date": "01/05/2024",
      "notes": "Migrasi dari sistem lama"
    }
  ]
}
```

Perilaku import:

- Seluruh proses berjalan dalam satu transaksi; jika ada data tidak valid atau referensi hilang, semua perubahan di-rollback dan perintah keluar dengan kode error.
- Kode master, NIK, kode item, serta timestamp/status QR dipertahankan. QR yang sudah ada tidak dihapus.
- Semua variasi nama vendor yang cocok dengan pola `NO NAME` digabung ke fallback (`Tanpa Vendor`).
- Output menampilkan rekonsiliasi jumlah baris sumber, diproses, dan total di database untuk setiap entitas.
- Contoh payload lengkap dan pengujiannya ada di `tests/Feature/ImportLegacyDataTest.php`.

Catatan: data legacy asli belum tersedia di lingkungan pengembangan ini. Import data produksi menunggu file ekspor nyata.

## Pengujian & Pemeriksaan Kode

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run types:check
npm run build
```

Test mencakup autentikasi, matriks otorisasi seluruh endpoint, master data, item group, item & QR, mutasi, report, maintenance, import data lama, serta performa daftar 10.000 aset.

## Struktur Proyek

```text
app/
  Console/Commands/       # Perintah itam:import
  Enums/                  # Role, ItemStatus, MutationType
  Exports/                # ArrayExport untuk XLSX
  Http/Controllers/       # Controller web & auth
  Http/Middleware/        # EnsureRole, EnsureAccountActive, Inertia
  Models/                 # Model Eloquent + trait Auditable
  Services/               # MutationService, ReportService, LegacyDataImporter, ItemCodeGenerator
  Support/                # Definisi checklist maintenance
database/
  migrations/             # Skema seluruh tabel
  factories/              # Factory untuk test
  seeders/                # DatabaseSeeder + data contoh
docs/
  PRD.md                  # Salinan PRD
  NOTES.md                # Catatan keputusan implementasi
resources/js/
  components/             # AppLayout, DataTable, FormModal, UI dasar
  pages/                  # Halaman Inertia React
  routes/ & actions/      # Helper Wayfinder (generated)
routes/web.php            # Route web & middleware role
tests/Feature/            # Feature test Pest
todo.md                   # Checklist implementasi T01–T21
```

## Dokumentasi & Status

- Kebutuhan produk: [`PRD.md`](PRD.md) / [`docs/PRD.md`](docs/PRD.md)
- Catatan implementasi dan asumsi: [`docs/NOTES.md`](docs/NOTES.md)
- Checklist tugas: [`todo.md`](todo.md)

Status: T01–T20 selesai dan teruji. T21 (deploy produksi Nginx/HTTPS, backup harian + uji restore, UAT, go-live) belum dikerjakan karena membutuhkan infrastruktur dan lingkungan produksi.

## Lisensi

Proyek internal. Menggunakan Laravel framework yang berlisensi MIT.

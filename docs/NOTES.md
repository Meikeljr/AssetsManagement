# Catatan Implementasi

Keputusan lintas tugas:
- Stack aktual: Laravel 13 + Inertia 3 + React + TypeScript + Vite + Tailwind v4 + SQLite. Sanctum/Spatie/Ant Design/TanStack Query tidak dipakai; autentikasi sesi kustom memakai tabel `accounts`, peran enum + middleware `role`, dan komponen UI sendiri.
- Asumsi: item berkualitas Rusak tidak dihitung Available; Lokasi menjadi bagian data Pengguna; kolom "maintenance" di Master Pengguna menampilkan jadwal maintenance berikutnya; QR berisi URL `/scan/{kode}`; tanpa LDAP/Google; ekspor data lama berformat JSON.
- Semua endpoint web dilindungi: guest diarahkan ke login, otorisasi dicek di server (middleware + ability), password di-hash, perubahan data dicatat di `audit_logs` (password disamarkan `[diubah]`).

## T01 Setup
- Starter Laravel 13 + Inertia 3 + React + Vite + Tailwind v4 dipakai langsung; `/api/health` mengembalikan `{status: ok}` dan dipanggil dari frontend (`resources/js/app.tsx`).
- `.env.example` memuat `APP_NAME="IT Assets Management"`, SQLite, dan `SESSION_LIFETIME=30`.

## T02 Database
- Semua tabel PRD dibuat lewat migration: accounts, master, employees, item_groups, items, mutations, maintenance_*, audit_logs.
- Seeder membuat akun admin/teknisi/viewer (password `password`) dan data contoh aset, mutasi, jadwal, serta maintenance; `migrate:fresh --seed` sukses.
- SQLite dipakai sebagai database (bukan MySQL); kolom tambahan mendukung pengembalian sebagian, pembatalan, dan buka ulang form.

## T03 Login
- Login memakai username atau email dengan pesan error generik; 5 kali gagal mengunci akun 15 menit; sesi 30 menit; logout dan ganti password tersedia.
- Akun nonaktif ditolak saat login dan sesinya diakhiri middleware `EnsureAccountActive`; ganti password tercatat di audit tanpa nilai rahasia.

## T04 Layout
- Header gelap "IT Assets Management" dengan menu akun (ganti password, logout), navbar putih berikon dengan dropdown, judul halaman, breadcrumb, dan aksi kanan atas.
- Route web terproteksi middleware auth/role; menu Master dan Akun Login hanya tampil untuk peran yang berhak, menu Teknisi/Viewer mengikuti matriks PRD.

## T05 Komponen bersama
- `DataTable` server-side (kotak Filter, Show 10/25/50/100, nomor urut, sort, pagination), `FormModal`, `ConfirmDialog`, dan `Button`/`ButtonLink` dipakai lintas halaman.
- Ekspor XLSX memakai Laravel Excel dengan kelas bersama `App\Exports\ArrayExport`.

## T06 CRUD generik
- Category, Brand, Warna, Departemen, Lokasi, Vendor, dan Afiliasi memakai satu pola `MasterController` dengan validasi per tipe.
- Master terpakai tidak bisa dihapus; setiap master punya tambah, edit, dan nonaktifkan (toggle).

## T07 Pengguna
- CRUD Pengguna mencakup NIK, nama, departemen, afiliasi, lokasi, no HP, email, dan status aktif; kolom maintenance menampilkan jadwal maintenance berikutnya.
- Pengguna yang masih memegang aset tidak dapat dinonaktifkan/dihapus; pengguna dengan riwayat mutasi atau maintenance juga tidak dapat dihapus.

## T08 Item Group
- CRUD, filter (cari, departemen, kategori, merek), halaman detail unit, dan validasi relasi; group yang masih punya unit tidak bisa dihapus.
- Available dihitung dari item berstatus Available dengan quality Baik; item Rusak tidak dihitung Available (asumsi dikonfirmasi: ya).

## T09 Penambahan Item
- Kode item otomatis mengikuti format lama `ITM-MKIT` + 8 digit (mulai 00110001) dan unik; status awal Available; kualitas Baik/Rusak.
- Status Used hanya berubah lewat mutasi; Dimusnahkan wajib tanggal dan alasan; edit dari status Used/Dimusnahkan diblokir; hapus hanya untuk item tanpa riwayat.
- Perubahan item tercatat di `audit_logs` lewat trait `Auditable`.

## T10 Mutasi
- Mutasi multi-item per transaksi (`transaction_no` sama), memakai DB transaction + `lockForUpdate`; satu item hanya boleh punya satu pemegang aktif.
- Serah terima, pindah pengguna, pengembalian sebagian/semua (termasuk Rusak), edit dengan alasan + audit before/after, pembatalan, dan pembatalan per transaksi tersedia.
- Item Rusak/Perbaikan/Dimusnahkan ditolak untuk serah terima; afiliasi di-snapshot pada mutasi agar report lama stabil.

## T11 Export XLSX
- Export item dan mutasi mengikuti filter/urutan aktif (bukan hanya halaman tampil); mutasi ditulis satu item per baris.
- Semua peran dapat mengekspor item/mutasi; nama file `penambahan-item_YYYY-MM-DD.xlsx` dan `mutasi-item_YYYY-MM-DD.xlsx`.

## T12 QR
- QR dibuat dengan Simple-QRCode untuk item belum punya QR, tersedia halaman cetak label; QR berisi URL `/scan/{kode}`.
- Scan mengarahkan guest ke login lalu kembali ke detail item; kode dan timestamp QR lama dipertahankan saat import/tidak dibuat ulang.

## T13 Report
- Report by Item, User, Vendor, Category, dan Afiliasi mendukung filter rentang tanggal, pencarian, sort, pagination, dan ekspor XLSX.
- Ekspor report dibatasi Admin IT dan Viewer sesuai matriks; Teknisi hanya bisa melihat.

## T14 History
- History by Item dan by User dihitung dari tabel mutasi (termasuk pengembalian/pembatalan) dengan filter tanggal, pencarian, sort, dan ekspor.
- History item menampilkan urutan mutasi; riwayat maintenance per unit ditampilkan di halaman detail item.

## T15 Dashboard
- Kartu total/available/used/perbaikan/rusak, grafik batang per kategori dan afiliasi (Tailwind/CSS, tanpa library chart), progres maintenance triwulan berjalan, daftar terlambat, dan 10 mutasi terakhir.
- Semua angka dihitung langsung dari data aktual (tidak disimpan terpisah).

## T16 Jadwal dan List Maintenance
- Jadwal massal dibuat untuk semua pengguna aktif pemegang aset di satu lokasi; satu aset satu jadwal per triwulan (unique constraint).
- Halaman jadwal mendukung filter tahun/triwulan/lokasi, edit tanggal/teknisi (terkunci jika form sudah submit); status Terlambat dihitung dari tanggal rencana.
- List Maintenance memfilter hari ini/minggu ini/triwulan/lokasi/teknisi dan menampilkan status Terjadwal/Draf/Selesai/Terlambat.

## T17 Form Maintenance
- Form mencakup bagian A–E, checklist 6 hardware (OK/Bermasalah/N/A) dan 6 OS preparation (Selesai/Tidak/N/A), validasi IP, dan catatan wajib untuk hardware Bermasalah.
- Draf dapat disimpan dan dilanjutkan; submit mengunci form dan menjadikan jadwal Selesai; Admin dapat membuka kembali dengan alasan yang tercatat di audit.
- Persetujuan pengguna wajib dicentang sebelum aksi hapus riwayat browser/file internet/software dianggap Selesai.

## T18 Report Realisasi
- Menampilkan kolom PRD, ringkasan persentase realisasi, ketepatan waktu, filter tahun/triwulan/lokasi/pengguna/teknisi/status, modal detail hasil pemeriksaan, dan ekspor XLSX sesuai filter.
- Progres maintenance triwulan berjalan disambungkan ke dashboard; ekspor report dibatasi Admin/Viewer.

## T19 Migrasi Data
- `php artisan itam:import {file.json}` mengimpor master, vendor, pengguna, item group, item, dan mutasi secara atomik (rollback jika gagal) serta menampilkan tabel rekonsiliasi Source/Processed/Total DB.
- Kode master, NIK, kode item, dan status/timestamp QR dipertahankan; semua variasi vendor `NO NAME` digabung ke `Tanpa Vendor` (dapat diubah via `--vendor-fallback`).
- Fixture format JSON ada di `tests/Feature/ImportLegacyDataTest.php`; data legacy asli belum tersedia di lingkungan ini sehingga eksekusi import nyata menunggu file ekspor.

## T20 Uji dan Keamanan
- `AuthorizationMatrixTest` memeriksa redirect guest untuk semua endpoint terproteksi, 403 untuk peran tanpa hak, dan akses sesuai matriks peran; aturan bisnis diuji di `AuthTest`, `MasterDataTest`, `ItemTest`, `ItemGroupTest`, `MutationTest`, `ReportTest`, `MaintenanceTest`.
- `PerformanceTest` menguji halaman daftar dengan 10.000 aset (halaman, pencarian, sort/pagination) tetap di bawah 2 detik di SQLite.
- Seluruh test Pest lulus pada verifikasi akhir: 111 test, 1.969 assertion.

## T21 Deploy
- Belum dikerjakan: memerlukan server produksi (Nginx, PHP-FPM, HTTPS), backup harian 30 hari + uji restore, UAT, dan go-live yang tidak tersedia di lingkungan pengembangan ini.

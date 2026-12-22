PRD: Web Manajemen Aset IT

Draf v1.0 · 22 Desember 2026

1. Ringkasan

Aplikasi web internal untuk mencatat aset IT, melacak siapa yang memakainya, dan menjalankan maintenance berkala. Backend dibangun dengan PHP dan frontend dengan React.

Masalah yang diselesaikan

- Data aset tersebar dan stok tersedia atau terpakai sulit diketahui.
- Riwayat perpindahan aset antar pengguna tidak tercatat.
- Jadwal dan hasil maintenance sulit dipantau.

Tujuan

- Setiap unit aset punya kode unik, status, dan riwayat lengkap.
- Stok per item group akurat secara otomatis dari transaksi.
- Realisasi maintenance per triwulan bisa dilihat dan diekspor.

Di luar cakupan versi 1: pembelian dan approval (procurement), perhitungan depresiasi, auto-discovery perangkat di jaringan, dan aplikasi mobile native.

2. Pengguna dan Hak Akses

“Akun login” dipisahkan dari “Pengguna aset” (karyawan), karena tidak semua pemakai aset perlu login.

| Fitur | Admin IT | Teknisi | Viewer / Manajer |
| Dashboard dan Report | Lihat, ekspor | Lihat | Lihat, ekspor |
| Item Group | Kelola | Lihat | Lihat |
| Transaksi Item | Kelola | Tambah mutasi | Lihat |
| Master | Kelola | Lihat | Tidak ada |
| Maintenance | Kelola semua | Isi dan submit | Lihat report |
| Akun login | Kelola | Tidak ada | Tidak ada |

3. Alur dan Navigasi

Login → Dashboard. Navbar berisi:

- Dashboard
- Item Group
- Transaksi Item: Penambahan Item, Mutasi Item
- Report: Item, User, Vendor, Category, Afiliasi, History by Item, History by User
- Master: Pengguna, Category, Merk/Brand, Vendor, Warna, Afiliasi, Departemen
- Maintenance: Jadwal, Form Maintenance, List Maintenance, Report Realisasi

Departemen dan Lokasi ditambahkan karena dibutuhkan oleh Item Group dan Jadwal Maintenance. Lokasi dikelola di halaman Master yang sama.

Acuan tampilan (sistem lama): header gelap berjudul IT Assets Management dengan menu akun, navbar putih berikon dengan dropdown, judul halaman dan breadcrumb, tombol utama di kanan atas, lalu kartu tabel. Setiap tabel punya kotak Filter, pilihan Show (default 10), nomor urut, dan kolom yang bisa diurutkan. Susunan ini dipertahankan agar pengguna tidak perlu belajar ulang.

4. Kebutuhan Fungsional

4.1 Login

- Input username atau email dan password, dengan pesan error yang tidak membocorkan akun mana yang terdaftar.
- Akun dikunci sementara setelah 5 kali gagal.
- Sesi habis setelah 30 menit tidak aktif. Tersedia logout dan ganti password.

4.2 Dashboard

- Kartu ringkasan: total aset, available, used, dalam perbaikan, rusak.
- Grafik aset per kategori dan per afiliasi.
- Progres maintenance triwulan berjalan (selesai dibanding terjadwal) dan daftar yang terlambat.
- 10 mutasi terakhir.

4.3 Item Group

Item group adalah jenis barang (misalnya Laptop Lenovo ThinkPad E14). Item adalah unit fisiknya.

| Kolom | Keterangan |
| Nama Barang | Nama item group |
| Departemen | Departemen pemilik |
| Kategori | Dari master |
| Merk / Vendor | Dari master |
| Available | Jumlah unit berstatus Available (otomatis) |
| Used | Jumlah unit berstatus Used (otomatis) |
| Action | Detail, Edit, Hapus |

Tersedia tambah item group, pencarian, filter departemen, kategori, dan merk, serta pagination. Detail menampilkan seluruh unit di dalamnya. Item group yang masih punya unit tidak boleh dihapus.

4.4 Transaksi Item: Penambahan Item

| Kolom / Field | Tampil di tabel | Aturan |
| No | Ya | Nomor urut |
| Kode Item | Ya | Otomatis dan unik, mengikuti format lama (contoh ITM-MKIT00110013) |
| Item | Ya | Nama atau model unit (contoh Asus A1404Z), di bawah satu item group |
| Tanggal Pembelian | Ya | Wajib, format 20 February 2024 |
| Warna | Ya | Dari master |
| Spesifikasi | Ya | Teks panjang, wajib |
| Vendor | Ya | Dari master |
| Harga | Tidak (form dan detail) | Rupiah, boleh kosong untuk data lama |
| Kualitas | Ya | Baik, Rusak (nilai lain bisa ditambahkan) |
| Status | Ya, berupa label warna | Item Available (biru), Used, Perbaikan, Dimusnahkan (merah) |
| Actions | Ya | Edit dan Hapus |

Halaman punya dua tombol utama:

- Tambah Item: membuka form penambahan unit baru.
- Check and Create QR: memeriksa item yang belum punya QR, membuatnya, lalu menyediakan label untuk dicetak. Scan QR membuka detail item setelah login. QR dan kode lama tetap berlaku.

Status awal adalah Item Available. Status Used hanya berubah lewat mutasi. Status Dimusnahkan wajib disertai tanggal dan alasan. Hapus hanya berlaku untuk item tanpa riwayat.

Ekspor XLSX: tombol Export XLSX di kanan atas mengunduh semua data sesuai filter dan urutan aktif, bukan hanya halaman yang tampil. Kolomnya: No, Kode Item, Item, Item Group, Tanggal Pembelian, Warna, Spesifikasi, Vendor, Harga, Kualitas, Status. Semua peran boleh mengekspor. Nama file: penambahan-item_YYYY-MM-DD.xlsx.

4.5 Transaksi Item: Mutasi Item

| Kolom | Keterangan |
| No | Nomor urut |
| Pengguna | Pemegang aset |
| Afiliasi | Terisi otomatis, contoh PT. Menumbar Kaltim (Sei Lais) |
| Item Group | Daftar bullet, bisa lebih dari satu |
| Item | Daftar bullet berisi nama item dan (kode item) |
| Tanggal Mutasi | Format 18 November 2026 |
| Actions | Kembalikan (tombol oranye) dan Edit (tombol biru) |

Tombol + Mutasi membuka form: pilih pengguna dan tanggal, lalu tambahkan satu atau beberapa item (contoh PC Desktop dan monitor). Tombol Kembalikan menampilkan daftar item pada baris itu, sehingga bisa dikembalikan sebagian atau semua.

Ekspor XLSX: tombol Export XLSX di sebelah + Mutasi mengunduh data sesuai filter aktif, dengan tambahan filter rentang tanggal mutasi. Satu item ditulis per baris agar mudah diolah. Kolomnya: No, Pengguna, Afiliasi, Item Group, Nama Item, Kode Item, Tanggal Mutasi. Semua peran boleh mengekspor. Nama file: mutasi-item_YYYY-MM-DD.xlsx.

Jenis mutasi: serah terima (Available → Used), pindah pengguna (tetap Used), dan pengembalian (Used → Available, atau Rusak).

Aturan

- Satu item hanya boleh dipegang satu pengguna pada satu waktu.
- Item berkualitas Rusak, atau berstatus Perbaikan atau Dimusnahkan, tidak bisa diserahkan.
- Item berkualitas Rusak tidak dihitung sebagai Available.
- Edit mutasi wajib disertai alasan, dan nilai lama tersimpan di audit log.
- Afiliasi disimpan pada saat mutasi, agar report lama tidak berubah jika pengguna pindah afiliasi.

4.6 Report

Semua report punya filter rentang tanggal, pencarian, pagination, dan ekspor XLSX.

| Report | Isi utama |
| By Item | Unit per item group, status, pemegang saat ini |
| By User | Aset yang sedang dipegang tiap pengguna |
| By Vendor | Jumlah unit dan total nilai pembelian per vendor |
| By Category | Total, available, used per kategori |
| By Afiliasi | Sebaran aset dan nilai per afiliasi |
| History by Item | Urutan pemegang dan maintenance satu unit |
| History by User | Semua aset yang pernah dipegang satu pengguna |

4.7 Master

- Pengguna: Nama, Afiliasi, no hp, email, maintenance, action.
- Category: Kode, Title, action.
- Merk/Brand, Warna, Departemen, Lokasi: kode, nama, status aktif.
- Vendor: nama, kontak, telepon, email, alamat.
- Afiliasi: kode, nama, status aktif.

Setiap master punya tambah, edit, dan nonaktifkan. Data yang sudah dipakai tidak bisa dihapus. Pengguna yang masih memegang aset tidak bisa dinonaktifkan.

5. Modul Maintenance

5.1 Jadwal Maintenance

- Filter: tahun, triwulan (Q1 Jan–Mar, Q2 Apr–Jun, Q3 Jul–Sep, Q4 Okt–Des), dan lokasi pengguna.
- Kolom: pengguna, lokasi, departemen, aset, tanggal rencana, teknisi, status.
- Admin bisa membuat jadwal massal untuk semua pengguna di satu lokasi, lalu mengubah tanggalnya.
- Satu aset hanya punya satu jadwal per triwulan.

5.2 Form Maintenance

A. Background dan parameter: pengguna, IP address (divalidasi), sistem operasi, aset yang diperiksa, tanggal, teknisi.

B. Hardware diagnostic: UPS, Fan, Hard Drive, Memory, Printer, Scanner. Tiap komponen diisi OK, Bermasalah, atau N/A, ditambah catatan.

C. Operating system service preparation (checklist Selesai / Tidak / N/A):

- Delete temporary files
- Delete browser history and cache files
- Clean out Windows temporary internet files
- Check the operating system and applications
- Remove unused software
- Check the internet connection

D. Virus and spyware scan and removal: aplikasi scanner, found (jumlah), remove (jumlah), issues, action.

E. Technical notes dan tombol Submit.

Aturan

- Bisa disimpan sebagai draf sebelum submit.
- Catatan wajib diisi jika ada komponen Bermasalah.
- Setelah submit, status jadwal menjadi Selesai dan form terkunci. Admin bisa membukanya kembali dengan alasan.
- Sebelum menghapus riwayat browser atau software, teknisi mencentang konfirmasi bahwa pengguna sudah setuju.

5.3 List Maintenance

- Daftar pengguna yang akan di-maintenance, diurutkan dari tanggal terdekat.
- Filter: hari ini, minggu ini, triwulan, lokasi, teknisi.
- Status: Terjadwal, Draf, Selesai, Terlambat.
- Tombol “Mulai” membuka form dengan data pengguna dan aset sudah terisi.

5.4 Report Realisasi

- Kolom: pengguna, lokasi, aset, tanggal rencana, tanggal realisasi, teknisi, status, ketepatan waktu.
- Filter: tahun, triwulan, lokasi, pengguna, teknisi, status.
- Ringkasan persentase realisasi.
- Ekspor XLSX sesuai filter yang aktif, dan lihat detail hasil pemeriksaan.

6. Arsitektur Teknis

| Lapisan | Rekomendasi |
| Frontend | React, TypeScript, Vite, React Router |
| UI dan data | Ant Design, TanStack Query, React Hook Form, Zod |
| Backend | PHP 8.3 atau lebih baru, Laravel, REST API |
| Autentikasi | Laravel Sanctum (cookie), role dengan Spatie Permission |
| Database | MySQL 8 |
| Ekspor XLSX | Laravel Excel |
| Deployment | Nginx, PHP-FPM, HTTPS |

7. Model Data

| Tabel | Kolom utama |
| accounts | id, username, email, password_hash, role, is_active |
| employees | id, nik, name, department_id, affiliation_id, location_id, is_active |
| departments, locations, affiliations, categories, brands, colors | id, code, name, is_active |
| vendors | id, name, contact, phone, email, address |
| item_groups | id, name, department_id, category_id, brand_id |
| items | id, code, name, item_group_id, vendor_id, color_id, purchase_date, specification, price, quality, status, qr_generated_at, disposed_at, disposal_reason |
| mutations | id, transaction_no, item_id, employee_id, affiliation_id, type, mutation_date, notes, created_by, cancelled_at, cancel_reason |
| maintenance_schedules | id, employee_id, item_id, year, quarter, planned_date, technician_id, status |
| maintenance_records | id, schedule_id, ip_address, os, scanner_app, found, removed, issues, action, notes, submitted_at |
| maintenance_checks | id, record_id, section, check_key, result, note |
| audit_logs | id, account_id, action, entity, entity_id, changes, created_at |

Available dan Used dihitung dari tabel items, bukan disimpan sebagai angka terpisah.

8. API Utama

| Endpoint | Fungsi |
| POST /api/login, POST /api/logout | Autentikasi |
| GET /api/dashboard | Ringkasan |
| CRUD /api/item-groups, /api/items; GET /api/items/export, /api/mutations/export | Data aset |
| GET, POST /api/mutations; POST /api/mutations/{id}/cancel | Mutasi |
| CRUD /api/master/{type} | Data master |
| GET /api/reports/{type}; GET /api/reports/{type}/export | Report dan XLSX |
| GET, POST /api/maintenance/schedules | Jadwal |
| POST /api/maintenance/records; POST /api/maintenance/records/{id}/submit | Form maintenance |
| GET /api/maintenance/realization | Report realisasi |

9. Kebutuhan Non-Fungsional

- Keamanan: password di-hash, proteksi CSRF, validasi dan otorisasi di server, rate limit login.
- Performa: halaman daftar tampil kurang dari 2 detik untuk 10.000 aset.
- Audit: semua perubahan data tercatat.
- Backup: harian, disimpan 30 hari, dan diuji pemulihannya.
- Tampilan: responsif, form maintenance nyaman di tablet.

10. Tahapan Pengerjaan

| Fase | Cakupan |
| 1 | Setup, login, role, master data |
| 2 | Item group, penambahan item, mutasi |
| 3 | Dashboard, report, ekspor |
| 4 | Maintenance |
| 5 | UAT, import data lama, go-live |

11. Kriteria Penerimaan

- Serah terima aset langsung mengubah angka Available dan Used.
- Sistem menolak penyerahan aset yang sedang dipakai orang lain tanpa mutasi pindah.
- History by Item dan by User cocok dengan data mutasi.
- Jadwal bisa difilter per tahun, triwulan, dan lokasi.
- File XLSX berisi data yang sama dengan tampilan terfilter.

12. Asumsi dan Hal yang Perlu Dikonfirmasi

- Aplikasi dipakai satu perusahaan dengan beberapa afiliasi.
- Maintenance dicatat per aset (PC atau laptop) milik pengguna.
- Apakah login perlu terhubung ke LDAP atau Google Workspace?
- Apa isi QR dan ukuran label yang dipakai sekarang?
- Apakah hasil maintenance butuh tanda tangan atau konfirmasi pengguna?
- Data sistem lama perlu dimigrasi. Apakah databasenya bisa diekspor, dan apakah vendor “NO NAME” akan dirapikan?

* Apakah benar item berkualitas Rusak tidak boleh berstatus Item Available? Di sistem lama masih ada yang begitu.

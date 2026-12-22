# TODO: Web Manajemen Aset IT

## Aturan kerja (hemat token)
- Satu sesi = satu nomor tugas. Mulai sesi baru setelah tugas selesai.
- Baca hanya bagian PRD yang disebut di [§] dan file yang terkait. Simpan PRD sebagai `docs/PRD.md`.
- Jangan tulis ulang file utuh, ubah bagian yang perlu saja. Jangan baca `vendor/`, `node_modules/`, atau file lock.
- Buat komponen generik sekali, lalu pakai ulang.
- Selesai = test lulus, centang `[x]`, commit, catat keputusan penting di `docs/NOTES.md` (maks. 3 baris per tugas).

Prompt tiap sesi:
> Kerjakan tugas T__ di todo.md. Baca hanya [§] terkait dan docs/NOTES.md. Jangan kerjakan tugas lain.

## Konteks tetap
- Stack: Laravel (PHP 8.3+), MySQL 8, Sanctum, Spatie Permission, Laravel Excel; React + TypeScript + Vite, Ant Design, TanStack Query.
- Struktur: `backend/`, `frontend/`, `docs/`.
- Peran: Admin IT, Teknisi, Viewer. Otorisasi selalu dicek di server.
- UI: header gelap, navbar putih dropdown, breadcrumb, tabel dengan Filter, Show (10), sort.

## Keputusan sebelum mulai
- [x] Database lama bisa diekspor? (untuk T02 dan T19)
- [x] Item berkualitas Rusak tidak dihitung Available? (asumsi: ya)
- [x] Lokasi masuk data Pengguna? (asumsi: ya, untuk filter jadwal)
- [x] Arti field "maintenance" di Master Pengguna
- [x] Isi QR dan ukuran label lama
- [x] Login perlu LDAP atau Google Workspace? (asumsi: tidak)

## Fase 1: Fondasi
- [x] **T01 Setup** [§6]: Laravel, React, Sanctum, CORS, `.env.example`. Selesai: frontend memanggil `/api/health`.
- [x] **T02 Database** [§7]: semua migration, relasi model, seeder peran, admin, dan data contoh. Pahami skema lama dulu jika ada. Selesai: `migrate --seed` sukses.
- [x] **T03 Login** [§2, §4.1]: login, logout, ganti password, rate limit, sesi 30 menit, middleware peran.
- [x] **T04 Layout** [§3]: header, navbar, breadcrumb, route terproteksi, menu sesuai peran.
- [x] **T05 Komponen bersama**: `DataTable` (server-side filter, sort, pagination), `FormModal`, `ConfirmDialog`, class dasar ekspor XLSX.

## Fase 2: Master
- [x] **T06 CRUD generik** [§4.7]: Category, Merk/Brand, Warna, Departemen, Lokasi, Vendor, Afiliasi dengan satu pola. Data terpakai tidak bisa dihapus.
- [x] **T07 Pengguna** [§4.7]: form dan tabel, termasuk departemen, afiliasi, lokasi, no HP, email.

## Fase 3: Aset (prioritas utama)
- [x] **T08 Item Group** [§4.3]: CRUD, filter, detail, hitung Available dan Used dari `items`.
- [x] **T09 Penambahan Item** [§4.4]: kode otomatis format lama (ITM-MKIT...), status, pemusnahan dengan alasan, audit log. Test: kode tidak ganda.
- [x] **T10 Mutasi** [§4.5]: multi-item per transaksi, kembalikan sebagian atau semua, edit dengan alasan, DB transaction dan row lock. Test: satu item tidak bisa dipegang dua orang.
- [x] **T11 Export XLSX** [§4.4, §4.5]: kedua halaman, ikut filter aktif, mutasi satu item per baris.
- [x] **T12 QR** [§4.4]: Check and Create QR, cetak label, scan membuka detail setelah login.

## Fase 4: Dashboard dan Report
- [x] **T13 Report** [§4.6]: By Item, User, Vendor, Category, Afiliasi, plus ekspor.
- [x] **T14 History** [§4.6]: by Item dan by User, plus ekspor.
- [x] **T15 Dashboard** [§4.2]: kartu, grafik, mutasi terakhir. Progres maintenance disambungkan di T18.

## Fase 5: Maintenance
- [x] **T16 Jadwal dan List** [§5.1, §5.3]: jadwal massal, filter tahun, triwulan, lokasi; status Terlambat.
- [x] **T17 Form Maintenance** [§5.2]: bagian A sampai E, draf, submit, kunci, buka ulang oleh Admin.
- [x] **T18 Report Realisasi** [§5.4]: filter, persentase, ekspor XLSX, progres di dashboard.

## Fase 6: Rilis
- [x] **T19 Migrasi data** [§12]: script import, rapikan vendor "NO NAME", pertahankan kode dan QR, cocokkan jumlah data.
- [x] **T20 Uji dan keamanan** [§9, §11]: cek hak akses tiap endpoint, uji 10.000 aset, semua kriteria penerimaan.
- [ ] **T21 Deploy**: Nginx, HTTPS, backup harian, uji restore, UAT, go-live.

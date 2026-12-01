# Arsitektur Sistem, ERD, dan Data Dictionary
## Aplikasi E-Bezetting PSDKP Cilacap

---

## 1. Ringkasan Audit Awal (Phase 1)

- **Workspace**: `D:\drive_Wahyu\Project_magang\E-Bezetting` awalnya hanya berisi `Master_Development_Prompt.txt` (belum ada source code aplikasi).
- **Environment**:
  - PHP `8.3.30` (CLI & ekstensi lengkap: `pdo_mysql`, `pdo_sqlite`, `gd`, `zip`, `mbstring`, `xml`, `fileinfo`, `intl`).
  - Composer `2.10.1`, Node.js `v24.18.0`, npm `11.16.0`, MySQL `8.4.3` (Laragon).
  - Database MySQL yang ditemukan di server lokal (`bezetting_psdkpclp`) dibiarkan utuh tanpa modifikasi; aplikasi baru dikonfigurasi menggunakan database terpisah `e_bezetting_psdkp` agar aman dan tidak merusak database eksisting.
- **Framework & Dependensi**:
  - Laravel 13 (`laravel/framework` ^13.17) + Blade + Vite.
  - `phpoffice/phpspreadsheet` untuk Impor dan Ekspor Excel (`.xlsx`/`.xls`/`.csv`).
  - `barryvdh/laravel-dompdf` untuk Ekspor Laporan PDF.
  - Frontend: Bootstrap 5, Bootstrap Icons, Chart.js, Vanilla JavaScript, serta CSS modern sesuai panduan *Modern Web Guidance*.

---

## 2. Arsitektur Sistem

Aplikasi menggunakan arsitektur **Modular Monolith Laravel MVC + Service Layer**:

1. **Presentation Layer (Blade + Bootstrap 5 + Vanilla JS + Chart.js)**
   - Layout utama (`layouts/app.blade.php`) dengan sidebar responsif, navbar breadcrumb, notifikasi, serta tampilan publik/autentikasi (`layouts/auth.blade.php`).
   - Komponen UI reusable (`x-stat-card`, `x-status-badge`, `x-empty-state`, `x-confirm-modal`, `x-alert`).
2. **Routing & Middleware Layer**
   - `auth` & `active` (memastikan user aktif).
   - `role:...` (`RoleMiddleware`) untuk pembatasan akses berbasis RBAC (`super_admin`, `admin_kepegawaian`, `admin_unit`, `pimpinan_viewer`).
3. **Request Validation Layer (`app/Http/Requests/`)**
   - Validasi server-side terstruktur, sanitasi input, dan validasi format/ukuran dokumen PPNS serta file impor Excel.
4. **Business Logic & Service Layer (`app/Services/`)**
   - `BezettingCalculationService`: Satu sumber kebenaran (*single source of truth*) untuk perhitungan Bezetting PNS, Bezetting PPPK, Total Bezetting, Selisih (`+`/`-`/`0`), Persentase Pemenuhan, serta deteksi pegawai/unit/jabatan yang belum terpetakan. Digunakan seragam oleh Dashboard, Master Peta Jabatan, Halaman Analisis Bezetting, Rekapitulasi, Ekspor Excel, dan Laporan PDF.
   - `ExcelImportService`: Preview berbasis validasi baris demi baris, deteksi duplikat, validasi NIP, dan komitmen atomik berbasis `DB::transaction` dengan `upsert`/update aman.
   - `ExcelExportService` & `ReportingService`: Menghasilkan laporan Excel dan PDF berbasis query aktual real-time.
   - `AuditLogService`: Mencatat perubahan data penting (CRUD data pegawai, peta jabatan, pemetaan, user/role, impor, pengaturan).
5. **Data Access Layer (Eloquent ORM + MySQL 8.4)**
   - Relasi terstruktur dengan foreign key, unique constraint, soft delete / status aktif, dan indexing untuk mencegah N+1 query.

---

## 3. Prinsip Pemetaan & Engine Perhitungan Bezetting

1. **Pemisahan `unit_kerja` dan `unit_organisasi`**:
   - `unit_kerja` merepresentasikan lokasi penempatan pegawai pada Data ASN.
   - `unit_organisasi` merepresentasikan satuan organisasi pada Master Peta Jabatan.
   - Keduanya **tidak digabung** dan **tidak dicocokkan otomatis berdasarkan kemiripan string**, melainkan dihubungkan secara eksplisit oleh administrator melalui `pemetaan_unit`.
2. **Penempatan Tunggal Berlaku (`penempatan_pegawai`)**:
   - Histori penempatan tetap tersimpan (`tanggal_mulai`, `tanggal_selesai`), namun hanya penempatan dengan `is_current = true` (maksimal satu penempatan aktif per pegawai untuk perhitungan Bezetting standar UPT) yang dihitung agar tidak terjadi hitung ganda.
3. **Pemetaan Jabatan Eksplisit (`pemetaan_jabatan`)**:
   - Nomenklatur `jabatan` pada Data ASN dan `nama_jabatan` pada `peta_jabatan` dihubungkan secara eksplisit melalui `pemetaan_jabatan` (`jabatan_id` -> `peta_jabatan_id`).
4. **Aturan Hitung Tetap**:
   - **Seluruh** pegawai dengan jenis ASN `PNS` dan `PPPK` yang tercatat pada `unit_kerja` melalui penempatan berlaku masuk dalam perhitungan Bezetting (tanpa memfilter keluar status kepegawaian tertentu).
   - `Total Bezetting = Bezetting PNS + Bezetting PPPK`
   - `Selisih (+/-) = Total Bezetting - Kebutuhan`
     - `> 0`: Kelebihan pegawai (`+N`)
     - `< 0`: Kekurangan pegawai (`-N`)
     - `0`: Sesuai kebutuhan (`0`)
   - Persentase pemenuhan: `kebutuhan > 0 ? round((total_bezetting / kebutuhan) * 100, 1) : null` (menghindari pembagian dengan nol).
   - Pegawai yang penempatan/pemetaan unit/pemetaan jabatannya belum lengkap tetap ditampilkan pada laporan **Data Belum Terpetakan** agar segera dipetakan oleh admin.

---

## 4. Entity Relationship Diagram (Conceptual, Logical & Physical)

```mermaid
erDiagram
    users ||--o{ user_roles : "has"
    roles ||--o{ user_roles : "assigned_to"
    users ||--o{ audit_logs : "performs"

    jenis_asn ||--o{ pegawai : "classifies"
    status_kepegawaian ||--o{ pegawai : "describes"
    pangkat_golongan ||--o{ pegawai : "ranks"
    jenjang_pendidikan ||--o{ pegawai : "educates"

    pegawai ||--o{ penempatan_pegawai : "placed_in"
    unit_kerja ||--o{ penempatan_pegawai : "hosts"
    jabatan ||--o{ penempatan_pegawai : "occupies"

    unit_kerja ||--o{ pemetaan_unit : "mapped_via"
    unit_organisasi ||--o{ pemetaan_unit : "target_of"

    unit_organisasi ||--o{ peta_jabatan : "contains"
    jabatan ||--o{ pemetaan_jabatan : "mapped_from"
    peta_jabatan ||--o{ pemetaan_jabatan : "mapped_to"

    pegawai ||--o{ pegawai_kewenangan : "holds"
    kewenangan ||--o{ pegawai_kewenangan : "granted_to"

    pegawai ||--o| pengawas_perikanan : "specializes_as"
    kewenangan ||--o{ pengawas_perikanan : "authorizes"
    pegawai ||--o| data_polsus : "registered_as"
    pegawai ||--o| data_ppns : "appointed_as"
    data_ppns ||--o{ ppns_dokumen : "attaches"
```

---

## 5. Data Dictionary

### 5.1. Autentikasi, Otorisasi & Pengaturan

| Tabel | Kolom Utama | Tipe & Constraint | Keterangan |
|---|---|---|---|
| `users` | `id`, `name`, `email`, `password`, `unit_kerja_id` (nullable FK), `is_active` | PK, `email` UNIQUE, FK -> `unit_kerja` | Akun pengguna sistem |
| `roles` | `id`, `slug`, `nama_role`, `deskripsi`, `is_active` | PK, `slug` UNIQUE | Role: `super_admin`, `admin_kepegawaian`, `admin_unit`, `pimpinan_viewer` |
| `user_roles` | `id`, `user_id`, `role_id` | PK, UNIQUE(`user_id`, `role_id`), FK cascade | Relasi pengguna dengan role |
| `system_settings` | `id`, `key`, `value`, `group`, `label`, `type` | PK, `key` UNIQUE | Profil aplikasi, identitas UPT PSDKP Cilacap, format laporan |
| `audit_logs` | `id`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`, `user_agent` | PK, FK `user_id` nullOnDelete, JSON | Audit trail perubahan data penting |

### 5.2. Master Referensi Kepegawaian

| Tabel | Kolom Utama | Tipe & Constraint | Keterangan |
|---|---|---|---|
| `jenis_asn` | `id`, `kode`, `nama`, `is_bezetting_counted`, `is_active` | PK, `kode` UNIQUE | Nilai baku: `PNS`, `PPPK` |
| `status_kepegawaian` | `id`, `kode`, `nama`, `keterangan`, `is_active` | PK, `kode` UNIQUE | Status kepegawaian ASN sesuai sumber |
| `pangkat_golongan` | `id`, `golongan`, `pangkat`, `urutan`, `is_active` | PK, `golongan` UNIQUE | Referensi golongan & pangkat ASN |
| `jenjang_pendidikan` | `id`, `kode`, `nama`, `urutan`, `is_active` | PK, `kode` UNIQUE | Referensi jenjang pendidikan |
| `unit_kerja` | `id`, `kode_unit`, `nama_unit`, `keterangan`, `is_active` | PK, `kode_unit` UNIQUE | Unit kerja pada Data ASN |
| `unit_organisasi` | `id`, `kode_organisasi`, `nama_organisasi`, `keterangan`, `is_active` | PK, `kode_organisasi` UNIQUE | Unit organisasi pada Master Peta Jabatan |
| `jabatan` | `id`, `kode_jabatan`, `nama_jabatan`, `keterangan`, `is_active` | PK, `kode_jabatan` UNIQUE | Referensi jabatan pada Data ASN |

### 5.3. Data ASN, Penempatan, Peta Jabatan & Pemetaan

| Tabel | Kolom Utama | Tipe & Constraint | Keterangan |
|---|---|---|---|
| `pegawai` | `id`, `nip`, `nama_pegawai`, `golongan`, `pangkat`, `tmt_pangkat_golongan`, `jenis_asn`, `status`, `jfu_jft`, `grade`, `pendidikan`, `jurusan_pendidikan`, `diklat_pengawas_perikanan`, `lhkpn`, `polsus_nomor_sertifikat`, `no_hp`, `email_aktif`, `email_kkp`, plus FK opsional (`jenis_asn_id`, `status_kepegawaian_id`, `pangkat_golongan_id`, `jenjang_pendidikan_id`), `is_active`, `deleted_at` | PK, `nip` UNIQUE, INDEX(`nama_pegawai`), INDEX(`jenis_asn`) | Menyimpan seluruh atribut sumber Data ASN + referensi terstruktur |
| `penempatan_pegawai` | `id`, `pegawai_id`, `unit_kerja_id`, `jabatan_id`, `tanggal_mulai`, `tanggal_selesai`, `is_current`, `keterangan` | PK, FK cascade/restrict, INDEX(`pegawai_id`, `is_current`) | Menghubungkan pegawai dengan unit kerja & jabatan |
| `peta_jabatan` | `id`, `unit_organisasi_id`, `kedudukan_peta`, `nama_jabatan`, `kebutuhan`, `jenis_jabatan`, `eselon`, `jabatan_fungsional`, `jenjang`, `is_active` | PK, FK `unit_organisasi_id`, `kebutuhan` UNSIGNED INT | Master Peta Jabatan (hanya satu kolom `kebutuhan`; Bezetting dihitung otomatis) |
| `pemetaan_unit` | `id`, `unit_kerja_id`, `unit_organisasi_id`, `is_active`, `keterangan` | PK, UNIQUE(`unit_kerja_id`, `unit_organisasi_id`), FK | Pemetaan eksplisit Unit Kerja -> Unit Organisasi |
| `pemetaan_jabatan` | `id`, `jabatan_id`, `peta_jabatan_id`, `is_active`, `keterangan` | PK, UNIQUE(`jabatan_id`, `peta_jabatan_id`), FK | Pemetaan eksplisit Jabatan ASN -> Peta Jabatan |

### 5.4. Kewenangan & Kompetensi Khusus

| Tabel | Kolom Utama | Tipe & Constraint | Keterangan |
|---|---|---|---|
| `kewenangan` | `id`, `nama_kewenangan`, `deskripsi`, `is_active` | PK, `nama_kewenangan` UNIQUE | Master jenis kewenangan |
| `pegawai_kewenangan` | `id`, `pegawai_id`, `kewenangan_id`, `tanggal_sk`, `nomor_sk`, `keterangan` | PK, UNIQUE(`pegawai_id`, `kewenangan_id`), FK | Relasi many-to-many pegawai dan kewenangan |
| `pengawas_perikanan` | `id`, `pegawai_id`, `nama_organisasi`, `kewenangan_id`, `keterangan` | PK, UNIQUE(`pegawai_id`), FK `pegawai_id`, FK `kewenangan_id` | Data Pengawas Perikanan (identitas, NIP, golongan, pangkat, unit kerja, jenis ASN diambil dari relasi `pegawai`) |
| `data_polsus` | `id`, `pegawai_id`, `no_kta`, `tanggal_terbit`, `keterangan` | PK, UNIQUE(`pegawai_id`), UNIQUE(`no_kta`), FK `pegawai_id` | Data Polsus; `no_kta` terpisah dari `pegawai.polsus_nomor_sertifikat` |
| `data_ppns` | `id`, `pegawai_id`, `instansi`, `nomor_skep_ppns`, `tanggal_sk`, `wilayah_kerja`, `nomor_kta_ppns`, `tanggal_kta`, `masa_berlaku_kta`, `keterangan` | PK, UNIQUE(`pegawai_id`), FK `pegawai_id` | Data PPNS, SK Kemenkumham, dan KTA PPNS |
| `ppns_dokumen` | `id`, `data_ppns_id`, `kategori_dokumen`, `nama_file_asli`, `path_file`, `mime_type`, `ukuran_file`, `uploaded_by` | PK, FK `data_ppns_id` cascade | Metadata dokumen PPNS (`BA Sumpah`, `Sertifikat`, `SK KEMENKUMHAM`, `KTA PPNS`) tersimpan di private storage |

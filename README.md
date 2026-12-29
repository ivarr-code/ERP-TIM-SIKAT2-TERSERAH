# ERP Terintegrasi PT Megah Abadi (MM, SD, PP & FI)

Aplikasi Enterprise Resource Planning (ERP) berbasis web yang mengintegrasikan empat modul utama — **Material Management (MM)**, **Sales & Distribution (SD)**, **Production Planning (PP)**, dan **Finance & Accounting (FI)** — secara *native* dalam satu aplikasi **Laravel 11** dan satu basis data terpusat **Supabase PostgreSQL** untuk perusahaan manufaktur dan ritel perhiasan emas & perak **PT Megah Abadi**.

- **URL Produksi Live:** https://erp-tim-sikat-terserah.vercel.app
- **Mata Kuliah:** *Enterprise Resource Planning* — Kelas `BS1TI-47-REG11` (S1 Teknik Industri, Universitas Telkom)
- **Dosen Pengampu:** Fahmy Habib Hasanudin, S.T., M.T.

### Tim Pengembang (Kolaborasi 4 Modul)
- **Kelompok SIKAT2 (Modul MM & SD):**
  - Hasbi Nadhir Qashid
  - Fauzan Alga Pratama Zarman
  - Rani Mustika
- **Kelompok Terserah (Modul PP & FI):**
  - Muhammad Wildan Rantisi
  - Muhammad Yasin
  - Nabila Andini Zhafarina

---

## Cakupan 4 Modul Terpadu

### 1. Material Management (`MM`)
- **Purchase Requisition & Approval Berjenjang (`ME51N` / `ME54N`):** Pengajuan pembelian manual, stok minimum, shortage SO, maupun *auto-PR* dari MRP (`PP_MRP`), dengan persetujuan Manager sebelum konversi ke PO.
- **Purchase Order & Overdue Monitoring (`ME21N` / `ME2N`):** Penerbitan PO resmi (beserta ekspor PDF) dan peringatan otomatis untuk PO yang melewati tanggal jatuh tempo kirim.
- **Goods Receipt, Auto-Serial Barcode & Retur Pemasok (`MIGO`):** Penerimaan PO (Mov 101) yang otomatis menerbitkan nomor batch/serial (`{TYPE}-{CAT}-{PURITY}-{YYMM}-{SEQ4}`), cetak label barcode Code 128 PDF, validasi QC, serta **Retur ke Pemasok** (Mov 122) yang tersinkron ke FI.
- **Logistics Invoice Verification (`MIRO`):** Pencocokan tiga arah (**Three-Way Match**: PO vs GR vs Faktur Pemasok) dengan pemblokiran otomatis jika terdapat selisih dan posting langsung ke Utang Usaha (AP) FI.
- **Stok Realtime Multi-Lokasi & Dual UOM (`MMBE`):** Transparansi stok real-time per material, batch/serial, SPK asal, dan 5 lokasi (`WH-PUSAT`, `TOKO-PST`, `CBG-BDG`, `CBG-JKT`, `EVT-EXB`) lengkap dengan filter **Dual UOM (`butir` & `karat`)** untuk batu mulia (`RM-BTU-BRL`, `RM-BTU-ZRC`).
- **Stock Transport Order (`ME27`):** Transfer stok antar lokasi dengan status *in-transit* (Mov 641 → Mov 101) yang menjaga nomor batch/serial dan SPK asli hingga diterima cabang.
- **Physical Inventory / Stock Opname (`MI01`):** Hitung fisik berbasis scan barcode, kalkulasi varian sistem vs fisik, persetujuan Manager, serta posting otomatis jurnal penyesuaian persediaan ke FI (akun `5200`).

### 2. Sales & Distribution (`SD`)
- **Sales Order / POS Scan Barcode & Dynamic Pricing (`VA01`, `VK11`):** Pembuatan SO via scan barcode, kalkulasi harga logam dinamis `(berat × kadar/1000 × harga logam harian) + ongkos pembuatan + nilai batu`, serta **Availability Check (ATP)** real-time yang membaca stok MM + PO masuk dan mendukung opsi *Auto-PR* ke MM atau *Backorder* ke MRP (PP).
- **Outbound Delivery, Barcode Picking & PGI (`VL01N`):** Picking berbasis scan barcode batch spesifik, surat jalan PDF, dan **Post Goods Issue (Mov 601)** yang langsung memotong stok batch di MM.
- **Billing Invoice & Document Flow (`VF01`, `DOCFLOW`):** Penerbitan faktur pelanggan (PDF + jurnal AR/Pendapatan/HPP otomatis ke FI) dan pelacakan **Document Flow** lengkap dari Invoice kembali ke nomor serial batch hingga SPK produksi asalnya.

### 3. Production Planning (`PP`)
- **BOM & Routing (`CS01`):** Pengelolaan *Bill of Materials* terhubung langsung ke Material Master MM dengan kalkulasi berat gram otomatis (termasuk aktivasi BOM sampel), serta Routing 3 Work Center (`WC-RD` R&D 80 jam/mgg, `WC-MLD` Molding 120 jam/mgg, `WC-PRD` Produksi 200 jam/mgg).
- **MRP & Jadwal Kapasitas (`MD02`):** Perhitungan kebutuhan produksi dari Sales Order vs stok FG live MMBE, pengecekan reservasi SPK & kapasitas Work Center, sinkronisasi *Promise Date* ke SD (`IF-02`), dan penerbitan *Auto-PR* ke MM jika bahan baku kurang (`IF-04`).
- **Eksekusi SPK / Production Order (`CO01`):** Siklus 6 tahap atomik (`DRAFT → RELEASED → GI_DONE → RD_DONE → MOLDING_DONE → PROD_DONE → COMPLETED`) yang memotong bahan baku di MMBE (`IF-05a`), membukukan biaya WIP & upah 3 tahap (`IF-07`), dan mencetak batch/serial Barang Jadi baru di MMBE (`IF-05b`).

### 4. Finance & Accounting (`FI`)
- **Chart of Accounts (12 Akun):** `1100` Kas & Bank, `1200` Piutang Usaha (AR), `1300` Persediaan RM/SC, `1310` Persediaan WIP, `1320` Persediaan FG, `2100` Utang Usaha (AP), `2110` GR/IR Clearing, `2300` Utang Upah Produksi, `3100` Modal Disetor, `4100` Pendapatan Penjualan, `5100` Harga Pokok Penjualan (HPP), dan `5200` Selisih Penyesuaian Stok (Opname).
- **Jurnal Umum & Buku Besar Otomatis (`FB03`):** Pembukuan *double-entry* otomatis dan idempoten dari seluruh transaksi MM, PP, dan SD.
- **Kontrol Piutang (AR) & Utang (AP) (`FBL5N`):** Eksekusi 3-Way Match (`GR/IR → AP`), pembayaran utang vendor AP, dan penerimaan pelunasan piutang AR yang langsung memperbarui status dokumen di MM (`MIRO`) dan SD (`VF01`).
- **Laporan Keuangan Real-Time (`F.01`):** **Trial Balance (Neraca Saldo)**, **Laporan Laba Rugi (P&L)**, **Neraca (Balance Sheet)** dengan validasi keseimbangan otomatis 100%, serta **Analisis Umur Piutang (AR Aging)**.

---

## 8 Titik Integrasi Native (`IF-01` s.d. `IF-08`)

Seluruh 8 jalur integrasi berjalan secara atomik dalam satu transaksi database PostgreSQL (tanpa `localStorage` dan tanpa jeda *polling*), dan seluruh riwayat *event*-nya terekam real-time pada menu **Master & Integrasi → Monitor Integrasi (`IFMON`)**.

| Kode | Arah Modul | Proses Bisnis | Dampak Database Real-Time |
| --- | --- | --- | --- |
| **`IF-01`** | `SD → PP` | Sales Order → MRP Demand | SO baru di `VA01` langsung muncul sebagai permintaan produksi di antrean `MD02` & tercatat di `integration_logs`. |
| **`IF-02`** | `PP → SD` | Promise Date & Progres SPK | Hasil MRP & transisi tahap SPK langsung memperbarui `pp_promise_date`, `pp_status`, `pp_spk_number`, dan `document_flows` pada SO. |
| **`IF-03`** | `MM → PP` | Cek Stok MMBE Real-Time | MRP membaca saldo live FG & bahan baku (dikurangi reservasi SPK aktif) langsung dari `stock_balances`. |
| **`IF-04`** | `PP → MM` | Auto Purchase Requisition | Kekurangan bahan baku hasil MRP otomatis menerbitkan PR (`source_type = PP_MRP`) di antrean approval Manager MM (`ME54N`). |
| **`IF-05`** | `PP → MM` | GI Bahan Baku & GR Serial FG | Eksekusi SPK memotong stok RM di `WH-PUSAT` (`GI_PP`) dan menerbitkan batch/serial FG baru di MMBE (`GR_PP_FG`). |
| **`IF-06`** | `MM ↔ FI` | GR/IR, MIRO, Opname & AP | GR PO mencatat `Dr 1300 / Cr 2110`, MIRO 3-Way Match kliring ke `2100 AP`, Stock Opname & Mov 122 menyesuaikan persediaan, dan pembayaran AP memperbarui status `MIRO` ke `PAID`. |
| **`IF-07`** | `PP → FI` | Biaya WIP, Upah & Nilai FG | GI material (`Dr 1310 / Cr 1300`), upah R&D/Molding/Produksi (`Dr 1310 / Cr 2300`), dan GR FG (`Dr 1320 / Cr 1310`) langsung masuk buku besar. |
| **`IF-08`** | `SD ↔ FI` | Billing AR, HPP & Pelunasan | Billing `VF01` mencatat `AR/Pendapatan` & `HPP/FG`; pelunasan AR di FI mencatat `Dr 1100 / Cr 1200` dan otomatis mengubah status Invoice SD menjadi `PAID (Lunas)`. |

---

## Daftar 7 Akun Demo Cepat (Quick Login)

Password default seluruh akun demo adalah **`password`** (juga tersedia sebagai tombol **Demo Cepat** 1-klik di halaman `/login` dan **Role Switcher** di pojok kanan atas):

| Role | Nama | Email | Lokasi | Akses Utama |
| --- | --- | --- | --- | --- |
| **Admin / Head Office** | Hasbi Nadhir | `admin@megahabadi.co.id` | `WH-PUSAT` | Seluruh 4 modul (`MM`, `SD`, `PP`, `FI`) & Master Data |
| **Purchasing (MM)** | Fauzan Alga | `purchasing@megahabadi.co.id` | `WH-PUSAT` | PR, PO, Verifikasi Tagihan (`MIRO`), Material & Pemasok |
| **Approver / Manager (MM)** | Rani Mustika | `manager@megahabadi.co.id` | `WH-PUSAT` | Persetujuan PR (`ME54N`), Stock Opname, Harga Logam & monitoring lintas modul |
| **Gudang Pusat (MM)** | Sikat | `gudang@megahabadi.co.id` | `WH-PUSAT` | Terima Barang (`MIGO`), Cek Stok (`MMBE`), STO, Opname & Pengiriman |
| **Sales & Cabang (SD)** | Rantisi | `sales.bdg@megahabadi.co.id` | `CBG-BDG` | Kasir/POS (`VA01`), Pengiriman (`VL01N`), Billing (`VF01`), Terima STO & Pelanggan |
| **Production Planning (PP)** | Muhammad Wildan | `pp@megahabadi.co.id` | `WH-PUSAT` | BOM & Routing (`CS01`), MRP (`MD02`), SPK Produksi (`CO01`) & Cek Stok (`MMBE`) |
| **Finance & Accounting (FI)** | Nabila Andini | `fi@megahabadi.co.id` | `WH-PUSAT` | Jurnal (`FB03`), Piutang AR & Utang AP (`FBL5N`), Laporan Keuangan (`F.01`) |

---

## Arsitektur & Panduan Instalasi Lokal

### Teknologi
- **Backend & Views:** Laravel 11 (PHP 8.2 / 8.3), Blade Templates, Alpine.js, Tailwind CSS + Vite
- **PDF & Barcode:** `barryvdh/laravel-dompdf`, `picqer/php-barcode-generator` (Code 128)
- **Database:** Supabase PostgreSQL (`eu-central-1`, produksi) — kompatibel 100% dengan SQLite untuk pengembangan lokal
- **Hosting:** Vercel Serverless (`vercel-php@0.7.4`, region `fra1`)

### Langkah Menjalankan Secara Lokal
```bash
git clone https://github.com/ivarr-code/ERP-TIM-SIKAT2-TERSERAH.git
cd ERP-TIM-SIKAT2-TERSERAH

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

Untuk mode lokal cepat dengan SQLite (default di `.env.example`), buat file kosong `database/database.sqlite` (atau arahkan `.env` ke kredensial PostgreSQL/Supabase Anda), lalu jalankan migrasi & seeder:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser, lalu klik salah satu dari 7 tombol **Demo Cepat** atau tekan **`Ctrl + K`** untuk melompat langsung dengan SAP T-Code (`MMBE`, `MIGO`, `MIRO`, `MI01`, `VA01`, `VL01N`, `VF01`, `CS01`, `MD02`, `CO01`, `FB03`, `FBL5N`, `F.01`, `IFMON`).

### Struktur Direktori Utama
```text
app/
├── Http/Controllers/
│   ├── MM/            # Material, PR, PO, STO, MIGO, MIRO, Stock Opname, MMBE
│   ├── SD/            # Customer, MetalPrice, SalesOrder, OutboundDelivery, Billing, DocFlow
│   ├── PP/            # BomRoutingController, MrpController, SpkController
│   ├── FI/            # JournalController, ArApController, FinancialReportController
│   ├── Api/           # IntegrationApiController (/api/integration/*)
│   └── IntegrationMonitorController.php
├── Models/            # Model Eloquent terintegrasi untuk seluruh entitas MM, SD, PP, FI
└── Services/          # StockService, PricingService, DocumentFlowService, PpMrpService,
                       # PpSpkService, FiAccountingService, TCodeRegistry
database/
├── migrations/        # Skema Master Data, MM, SD, PP, FI & indeks performa (PostgreSQL + SQLite)
└── seeders/           # DatabaseSeeder (MM & SD + 7 role) & PpFiSeeder (BOM, Routing, 12 CoA, Jurnal Awal)
resources/views/       # Blade templates (layouts/erp, auth, mm/, sd/, pp/, fi/, integration/, pdf/)
```

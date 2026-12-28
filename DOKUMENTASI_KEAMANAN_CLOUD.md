# Dokumentasi Keamanan, Infrastruktur Cloud, & Runbook Operasional — TemuKembali

Dokumen ini merupakan dokumentasi final keamanan terintegrasi untuk sistem **TemuKembali** (`https://temukembali-app.onrender.com`), mencakup **Security Policy**, **Inventaris Sertifikat TLS/PKI**, **Hasil Security Testing**, dan **Runbook Pemulihan Bencana (Disaster Recovery)**.

---

## 1. Security Policy (Kebijakan Keamanan Informasi)

### 1.1 Klasifikasi Data & Penanganan
| Tingkat Klasifikasi | Contoh Data | Kontrol Perlindungan |
|---|---|---|
| **Publik** | Judul barang, kategori, lokasi umum, tanggal kejadian, status laporan | Ditampilkan bebas tanpa login; seluruh output blade di-*escape* otomatis (`{{ }}`) untuk mencegah XSS. |
| **Rahasia / Sensitif** | `claim_pin`, `secret_note`, `reporter_id_number` (NIM/NIK), `reporter_contact` | Tidak pernah ditampilkan ke publik. Dienkripsi di level aplikasi menggunakan **AES-256-CBC** (`SafeEncrypted` cast) sebelum disimpan ke PostgreSQL. |
| **Kredensial Sistem** | Password akun admin/petugas/pimpinan, `APP_KEY`, `DB_PASSWORD` | Password di-hash dengan **Bcrypt**. Kunci & password hanya disimpan pada *Environment Variables* Render (tidak pernah ada di repositori Git). |

### 1.2 Kebijakan Kontrol Akses (RBAC & Prinsip *Least Privilege*)
Setiap akun pengelola dibatasi hak aksesnya sesuai peran pada tabel `users.role`:
1. **`admin` (Admin Utama):** Hak akses penuh (kelola laporan, ubah status, koreksi data, hapus permanen, lihat Rekap Bulanan, Audit Log, serta Monitoring & Backup/Restore).
2. **`petugas` (Petugas Pos):** Hak akses operasional harian (lihat laporan, ubah status termasuk isi lokasi/waktu penemuan & konfirmasi 24 jam, koreksi data, lihat Rekap Bulanan). **Ditolak (HTTP 403)** untuk menghapus laporan permanen, melihat Audit Log, maupun mengunduh/restore backup.
3. **`pimpinan` (Pimpinan / Atasan):** Hak akses baca dan evaluasi (*read-only*). Diarahkan ke **Rekapitulasi Bulanan** (`/admin/rekap`) dan dapat membaca daftar laporan tanpa izin mengubah atau menghapus data.

Seluruh percobaan akses tidak sah (`HTTP 403`) serta aktivitas autentikasi (`login_berhasil`, `login_gagal`, `logout`) otomatis dicatat ke tabel `audit_logs` beserta IP address dan timestamp WITA.

### 1.3 Kebijakan Availability, Backup, & Target SLA/RTO/RPO
* **Arsitektur Free Tier:** Render Web Service (region Singapore, 1 container Docker PHP 8.4) + Supabase Managed PostgreSQL (region Singapore).
* **Target Ketersediaan & Pemulihan (Realistis Free Tier):**
  * **Cold Start:** Web service Free Tier tertidur setelah ~15 menit inaktif (±50 detik saat permintaan pertama).
  * **RTO (*Recovery Time Objective*):** $\le$ 15 menit (re-deploy container dari GitHub + restore backup JSON melalui `/admin/monitoring`).
  * **RPO (*Recovery Point Objective*):** Bergantung pada unduhan backup JSON manual berkala yang dilakukan petugas pos (minimal mingguan atau sebelum pemeliharaan).
* **Aturan Retensi & Pengawasan:**
  * Laporan kehilangan baru berstatus `menunggu_konfirmasi` dan otomatis menjadi `hilang` jika melewati **24 jam**.
  * **Catatan Operasional Supabase Free Tier:** Database Supabase otomatis memasuki mode *paused* apabila tidak ada aktivitas selama **7 hari berturut-turut**.

---

## 2. Inventaris Sertifikat Digital & PKI (TLS Lifecycle)

Pemeriksaan sertifikat langsung terhadap endpoint produksi dilakukan pada **28 Desember 2026**:

| Komponen / Domain | Subject (`CN`) | Penerbit (CA / Issuer) | Protokol & Algoritma | Masa Berlaku (`NotBefore` – `NotAfter`) | Manajemen Siklus Hidup |
|---|---|---|---|---|---|
| **Web Produksi** (`temukembali-app.onrender.com:443`) | `CN=onrender.com` | `CN=WE1, O=Google Trust Services, C=US` | **TLS 1.3** (`sha256ECDSA`) | `2026-11-20 05:53:13` s.d. `2027-02-18 06:53:10` (±90 hari) | Terkelola otomatis (*ACME / Managed Certificates* oleh Cloudflare & Render Edge; *auto-renewal* sebelum kedaluwarsa). |
| **Database Cloud** (`aws-1-ap-southeast-1.pooler.supabase.com:5432`) | Managed Pooler SSL | Supabase / AWS Certificate | **PostgreSQL TLS** (`DB_SSLMODE=require`) | Terkelola penuh oleh penyedia cloud | Enkripsi jalur *in-transit* antara container Laravel Render dan PostgreSQL Supabase. |

---

## 3. Hasil Pengujian Keamanan & Fungsional (*Security Testing*)

### 3.1 Pemeriksaan HTTP Security Headers Produksi
Hasil verifikasi *response headers* langsung dari `https://temukembali-app.onrender.com`:
* `strict-transport-security: max-age=31536000; includeSubDomains` ✅ (HSTS aktif 1 tahun)
* `x-frame-options: SAMEORIGIN` ✅ (Anti-Clickjacking)
* `x-content-type-options: nosniff` ✅ (Anti-MIME Sniffing)
* `referrer-policy: strict-origin-when-cross-origin` ✅
* `permissions-policy: camera=(), microphone=(), geolocation=()` ✅
* `APP_DEBUG=false` ✅ (Stack trace tidak pernah bocor saat error; halaman 403/404/419/500 kustom ditampilkan)

### 3.2 Ringkasan Pengujian Otomatis (PHPUnit Feature Tests)
Total: **34 Test Cases / 240+ Assertions Lulus 100%** (dijalankan melalui `php artisan test`):
* **Privasi & Anti-Spam:** Data pelapor (nama, NIM/NIK, kontak, PIN, `secret_note`) terbukti tidak muncul pada halaman publik; bot terjebak *honeypot* `telepon_kantor`; rate limit form publik (`10/jam`) & login admin (`5/menit`) aktif.
* **Kriptografi & Enkripsi Kolom:** Data mentah di database untuk `claim_pin`, `secret_note`, `reporter_id_number`, dan `reporter_contact` terverifikasi tersimpan sebagai *ciphertext* AES-256-CBC, sekaligus tetap kompatibel membaca baris lama plaintext.
* **RBAC & Audit Trail:** Pengujian memastikan peran `petugas` menerima `HTTP 403` saat mencoba menghapus laporan/membuka Audit Log/Monitoring, dan peran `pimpinan` menerima `HTTP 403` saat mencoba memodifikasi status; seluruh aktivitas dan penolakan tercatat di `audit_logs`.
* **Monitoring, Backup, & Restore:** Pengujian memverifikasi endpoint `/health`, deteksi anomali login gagal (`>= 3` kali dalam 1 jam), unduhan backup JSON dengan hash `integrity_sha256`, penolakan file backup yang dimanipulasi, serta pemulihan laporan yang terhapus melalui fitur restore.

### 3.3 Temuan Audit Operasional & Mitigasi
* **Temuan saat Audit Langsung (28 Des 2026):** Endpoint `/up` mengembalikan `HTTP 200 OK`, namun rute utama mengembalikan `HTTP 500` karena proyek Supabase (`qqvocoisnrgcssxflakn`) berstatus nonaktif/paused setelah tidak ada trafik selama >7 hari, dan `/health` sebelumnya masih memakai middleware `StartSession` (driver `database`).
* **Perbaikan yang Diterapkan:** Middleware `StartSession` dilepas dari rute `/health` agar monitoring eksternal tetap menerima respons JSON `HTTP 503 {"status":"degraded","database":"disconnected"}` alih-alih halaman error 500 saat database terputus.

---

## 4. Runbook Operasional & Pemulihan Bencana (*Disaster Recovery*)

### 4.1 Prosedur Backup Rutin & Uji Restore
1. Masuk sebagai **Admin Utama** (`role: admin`) di `/admin/login`.
2. Buka menu **Monitoring** (`/admin/monitoring`).
3. Klik **Unduh Backup JSON** untuk menyimpan salinan kategori dan seluruh laporan (`temukembali-backup-YYYYMMDD-HHMMSS.json`). Simpan file ini pada media terpisah (komputer lokal & cloud drive kampus — prinsip **3-2-1**).
4. Untuk **uji restore** atau pemulihan saat data terhapus: pada panel **Restore / Uji Pemulihan Data**, unggah file `.json` hasil backup lalu klik **Jalankan Restore & Verifikasi**. Sistem memverifikasi kecocokan `integrity_sha256` sebelum memulihkan data secara transaksional.

### 4.2 Troubleshooting Insiden Umum

#### Insiden A: Website menampilkan halaman `500 — Terjadi kesalahan pada server` padahal kode baru berhasil di-deploy
* **Diagnosa:** Cek `https://temukembali-app.onrender.com/health`. Jika menghasilkan `503 {"status":"degraded","database":"disconnected"}`, artinya koneksi ke PostgreSQL Supabase terputus.
* **Penyebab Paling Umum:** Proyek Supabase Free Tier otomatis masuk mode **Paused** karena tidak menerima koneksi selama >7 hari.
* **Langkah Pemulihan:**
  1. Login ke [Supabase Dashboard](https://supabase.com/dashboard) dan pilih proyek `temukembali-db` (`qqvocoisnrgcssxflakn`).
  2. Jika muncul tombol **Restore project** / **Unpause**, klik tombol tersebut dan tunggu ±1–2 menit hingga status kembali **Healthy**.
  3. Akses kembali `/health` hingga menampilkan `200 OK {"status":"ok","database":"connected"}`.
  4. Jika diperlukan agar migrasi ulang berjalan, klik **Manual Deploy → Deploy latest commit** pada dashboard Render.

#### Insiden B: Terdeteksi Alert `Anomali Percobaan Login Gagal` di `/admin/monitoring`
1. Buka menu **Audit Log** (`/admin/audit-log`) dan filter aktivitas `Login Gagal` serta `Akses Ditolak (RBAC)`.
2. Identifikasi alamat IP dan email yang menjadi target percobaan masuk.
3. Jika ada indikasi kebocoran kata sandi akun petugas/admin, segera ganti kata sandi pengguna tersebut dan lakukan rotasi `APP_KEY` bila diperlukan sesuai kebijakan manajemen kunci.

#### Insiden C: Database Rusak atau Kehilangan Data Massal
1. Pastikan database PostgreSQL dalam keadaan aktif dan skema sudah termigrasi (`php artisan migrate --force --seed` otomatis dijalankan oleh `docker/run.sh`).
2. Masuk ke `/admin/monitoring`, unggah file backup `.json` terakhir yang valid, lalu jalankan **Restore & Verifikasi** untuk memulihkan kategori dan seluruh laporan.

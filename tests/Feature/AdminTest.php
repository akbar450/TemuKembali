<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Petugas Kampus',
            'email' => 'admin@kampus.ac.id',
            'password' => Hash::make('admin12345'),
        ]);

        $this->category = Category::create(['name' => 'Elektronik']);
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_admin_tanpa_login(): void
    {
        $response = $this->get(route('admin.reports.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_berhasil_login_dengan_kredensial_valid(): void
    {
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@kampus.ac.id',
            'password' => 'admin12345',
        ]);

        $response->assertRedirect(route('admin.reports.index'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_form_login_mendukung_autofill_browser(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
        $response->assertSee('autocomplete="username"', false);
        $response->assertSee('autocomplete="current-password"', false);
        $response->assertSee('Lihat password');
        $response->assertDontSee('Ingat saya');
    }

    public function test_admin_melihat_ringkasan_statistik_di_kelola_laporan(): void
    {
        Report::create([
            'code' => 'TK-STAT-TEST',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Kunci Motor Honda',
            'category_id' => $this->category->id,
            'description' => 'Kunci motor hilang di parkiran',
            'location' => 'Parkiran Utama',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Budi',
            'reporter_contact' => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Total Laporan');
        $response->assertSee('Barang Hilang');
        $response->assertSee('Barang Ditemukan');
        $response->assertSee('Dikembalikan');
    }

    public function test_login_gagal_menampilkan_pesan_error_umum(): void
    {
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@kampus.ac.id',
            'password' => 'password_salah',
        ]);

        $response->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $this->assertGuest();
    }

    public function test_admin_dapat_melihat_informasi_pelapor_di_detail(): void
    {
        $report = Report::create([
            'code' => 'TK-ADMIN1',
            'claim_pin' => '7412',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Tablet iPad Mini',
            'category_id' => $this->category->id,
            'description' => 'iPad warna abu-abu ada case biru',
            'secret_note' => 'Ada stiker apel digigit di sudut kanan bawah',
            'location' => 'Gedung Rektorat Lt 3',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Dosen Pembimbing',
            'reporter_role' => 'dosen',
            'reporter_id_number' => '197501012005011001',
            'reporter_contact' => '081122334455',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.show', $report->code));

        $response->assertStatus(200);
        $response->assertSee('Rincian barang');
        $response->assertSee('Tablet iPad Mini');
        $response->assertSee('Gedung Rektorat Lt 3');
        $response->assertSee('Dosen Pembimbing');
        $response->assertSee('Dosen');
        $response->assertSee('197501012005011001');
        $response->assertSee('081122334455');
        $response->assertSee('7412');
        $response->assertSee('stiker apel digigit');
        $response->assertDontSee('Ubah isi laporan');
    }

    public function test_admin_dapat_mengubah_status_dari_hilang_ke_ditemukan(): void
    {
        $report = Report::create([
            'code' => 'TK-STAT1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Jaket Parasut Hitam',
            'category_id' => $this->category->id,
            'description' => 'Jaket merk Uniqlo ukuran L',
            'location' => 'Masjid Kampus',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Zulfikar',
            'reporter_contact' => '081234567890',
        ]);

        // Wajib gagal jika lokasi, waktu, atau keterangan penemuan tidak diisi
        $invalidResponse = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'ditemukan',
        ]);
        $invalidResponse->assertSessionHasErrors(['found_location', 'found_at', 'found_notes']);
        $this->assertEquals('hilang', $report->fresh()->status);

        // Berhasil jika ketiga informasi penemuan diisi lengkap
        $response = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'ditemukan',
            'found_location' => 'Pos Satpam Gerbang Depan',
            'found_at' => '2026-12-28 09:45',
            'found_notes' => 'Ditemukan tergantung di pagar masjid dan diamankan petugas.',
        ]);

        $response->assertSessionHas('sukses', 'Status disimpan.');
        $updated = $report->fresh();
        $this->assertEquals('ditemukan', $updated->status);
        $this->assertEquals('Pos Satpam Gerbang Depan', $updated->found_location);
        $this->assertEquals('Ditemukan tergantung di pagar masjid dan diamankan petugas.', $updated->found_notes);
        $this->assertNotNull($updated->found_at);
    }

    public function test_admin_dapat_mengkonfirmasi_kehilangan_atau_menyelesaikan_laporan(): void
    {
        $report = Report::create([
            'code' => 'TK-KONF1',
            'type' => 'lost',
            'status' => 'menunggu_konfirmasi',
            'item_name' => 'Dompet Kulit Hitam',
            'category_id' => $this->category->id,
            'description' => 'Dompet kecil warna hitam polos',
            'location' => 'Kantin Teknik',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Fajar',
            'reporter_contact' => '081234567890',
        ]);

        $showResponse = $this->actingAs($this->admin)->get(route('admin.reports.show', $report->code));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Perlu Konfirmasi Pelapor (Batas Waktu 24 Jam)');
        $showResponse->assertSee('Hubungi Pelapor via WhatsApp');

        // Wajib mengisi deskripsi penyelesaian saat menandai selesai
        $invalidSelesai = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'selesai',
        ]);
        $invalidSelesai->assertSessionHasErrors(['resolution_note']);

        // Tandai selesai karena ditemukan sendiri oleh pemilik
        $resSelesai = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'selesai',
            'resolution_note' => 'Barang telah ditemukan oleh pemiliknya sendiri di kos.',
        ]);

        $resSelesai->assertSessionHas('sukses', 'Laporan ditandai selesai.');
        $updated = $report->fresh();
        $this->assertEquals('selesai', $updated->status);
        $this->assertEquals('Barang telah ditemukan oleh pemiliknya sendiri di kos.', $updated->resolution_note);
        $this->assertNotNull($updated->returned_at);

        // Status selesai adalah terminal dan tidak dapat diubah lagi
        $lockedRes = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'hilang',
        ]);
        $lockedRes->assertSessionHas('error');
        $this->assertEquals('selesai', $report->fresh()->status);
    }

    public function test_admin_dapat_melihat_rekapitulasi_bulanan_dan_lokasi_rawan(): void
    {
        // Tamu harus diarahkan ke login
        $this->get(route('admin.reports.recap'))->assertRedirect(route('admin.login'));

        // Dua laporan hilang di Area A pada Desember 2026 (lokasi berulang / rawan)
        Report::create([
            'code' => 'TK-REKAP1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Helm Bogo Hitam',
            'category_id' => $this->category->id,
            'description' => 'Helm bogo kaca datar warna hitam',
            'location' => 'Area A',
            'event_date' => '2026-12-05',
            'reporter_name' => 'Raka',
            'reporter_contact' => '081234567891',
        ]);

        Report::create([
            'code' => 'TK-REKAP2',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Jas Hujan Biru',
            'category_id' => $this->category->id,
            'description' => 'Jas hujan setelan warna biru tua',
            'location' => 'area a',
            'event_date' => '2026-12-12',
            'reporter_name' => 'Sinta',
            'reporter_contact' => '081234567892',
        ]);

        // Satu laporan di bulan berbeda (November 2026) — tidak boleh masuk Desember
        Report::create([
            'code' => 'TK-NOV1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Payung Lipat Bulan Lalu',
            'category_id' => $this->category->id,
            'description' => 'Payung lipat warna abu-abu',
            'location' => 'Area B',
            'event_date' => '2026-11-20',
            'reporter_name' => 'Tono',
            'reporter_contact' => '081234567893',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.recap', ['bulan' => '2026-12']));

        $response->assertStatus(200);
        $response->assertSee('Rekapitulasi Bulanan Laporan Barang Hilang');
        $response->assertSee('Area A');
        $response->assertSee('Rawan / Berulang');
        $response->assertSee('Helm Bogo Hitam');
        $response->assertSee('Jas Hujan Biru');
        $response->assertDontSee('Payung Lipat Bulan Lalu');
    }

    public function test_admin_dapat_mengubah_status_ke_dikembalikan_dan_mencatat_tanggal_pengembalian(): void
    {
        $report = Report::create([
            'code' => 'TK-STAT2',
            'type' => 'found',
            'status' => 'ditemukan',
            'item_name' => 'Tumbler Minum Biru',
            'category_id' => $this->category->id,
            'description' => 'Tumbler merk LocknLock warna biru dongker',
            'location' => 'Gazebo Tengah',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Petugas Kebersihan',
            'reporter_contact' => '087777777777',
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'dikembalikan',
        ]);

        $response->assertSessionHas('sukses', 'Ditandai dikembalikan.');
        $updated = $report->fresh();
        $this->assertEquals('dikembalikan', $updated->status);
        $this->assertNotNull($updated->returned_at);
    }

    public function test_status_dikembalikan_tidak_dapat_diubah_lagi(): void
    {
        $report = Report::create([
            'code' => 'TK-STAT3',
            'type' => 'lost',
            'status' => 'dikembalikan',
            'item_name' => 'Payung Lipat Biru',
            'category_id' => $this->category->id,
            'description' => 'Payung lipat motif kotak-kotak',
            'location' => 'Lobi Depan',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Sarah',
            'reporter_contact' => '088888888888',
            'returned_at' => now(),
        ]);

        // Coba ubah kembali ke hilang
        $response = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'hilang',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals('dikembalikan', $report->fresh()->status);
    }

    public function test_status_temuan_tidak_dapat_diubah_ke_hilang(): void
    {
        $report = Report::create([
            'code' => 'TK-STAT4',
            'type' => 'found',
            'status' => 'ditemukan',
            'item_name' => 'Buku Catatan Hitam',
            'category_id' => $this->category->id,
            'description' => 'Buku catatan bergaris sampul tebal',
            'location' => 'Ruang 204',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Hendra',
            'reporter_contact' => '081231231234',
        ]);

        // Status temuan hanya boleh menjadi dikembalikan
        $response = $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'hilang',
        ]);

        $response->assertSessionHasErrors(['status']);
        $this->assertEquals('ditemukan', $report->fresh()->status);
    }

    public function test_admin_dapat_mengubah_isi_laporan(): void
    {
        $report = Report::create([
            'code' => 'TK-EDIT1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Nama Barang Salah Typo',
            'category_id' => $this->category->id,
            'description' => 'Deskripsi sebelum diperbaiki admin',
            'location' => 'Lokasi Lama',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Doni',
            'reporter_contact' => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.reports.update', $report->code), [
            'item_name' => 'Nama Barang Benar Setelah Diubah',
            'category_id' => $this->category->id,
            'description' => 'Deskripsi yang sudah diperbaiki dengan lengkap',
            'location' => 'Lokasi Baru Diperbaiki',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Doni Pratama',
            'reporter_role' => 'mahasiswa',
            'reporter_id_number' => '2201010077',
            'reporter_contact' => '081234567899',
        ]);

        $response->assertSessionHas('sukses', 'Perubahan disimpan.');
        $updated = $report->fresh();
        $this->assertEquals('Nama Barang Benar Setelah Diubah', $updated->item_name);
        $this->assertEquals('Lokasi Baru Diperbaiki', $updated->location);
        $this->assertEquals('mahasiswa', $updated->reporter_role);
        $this->assertEquals('2201010077', $updated->reporter_id_number);
    }

    public function test_admin_dapat_menghapus_laporan(): void
    {
        $report = Report::create([
            'code' => 'TK-DEL1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Laporan Duplikat yang Mau Dihapus',
            'category_id' => $this->category->id,
            'description' => 'Laporan uji coba yang akan dihapus admin',
            'location' => 'Test Area',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Tester',
            'reporter_contact' => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.reports.destroy', $report->code));

        $response->assertRedirect(route('admin.reports.index'));
        $response->assertSessionHas('sukses', 'Laporan dihapus.');
        $this->assertDatabaseMissing('reports', ['code' => 'TK-DEL1']);
    }

    public function test_admin_dapat_logout(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_audit_log_mencatat_login_gagal_berhasil_ubah_status_dan_hapus(): void
    {
        // Tamu tidak boleh mengakses halaman audit log
        $this->get(route('admin.audit-logs.index'))->assertRedirect(route('admin.login'));

        // Login gagal dicatat tanpa menyimpan password
        $this->post(route('admin.login.submit'), [
            'email' => 'admin@kampus.ac.id',
            'password' => 'rahasia_salah_999',
        ]);
        $failedLog = AuditLog::where('action', 'login_gagal')->first();
        $this->assertNotNull($failedLog);
        $this->assertEquals('admin@kampus.ac.id', $failedLog->actor_email);
        $this->assertStringNotContainsString('rahasia_salah_999', $failedLog->description);

        // Login berhasil dicatat (diarahkan ke intended URL /admin/audit-log)
        $this->post(route('admin.login.submit'), [
            'email' => 'admin@kampus.ac.id',
            'password' => 'admin12345',
        ])->assertRedirect(route('admin.audit-logs.index'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_berhasil']);

        // Ubah status & hapus laporan dicatat
        $report = Report::create([
            'code' => 'TK-AUDIT1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Botol Minum Hitam',
            'category_id' => $this->category->id,
            'description' => 'Botol minum stainless warna hitam',
            'location' => 'Gedung A',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Bima',
            'reporter_contact' => '081234567890',
        ]);

        $this->actingAs($this->admin)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'dikembalikan',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ubah_status',
            'target_code' => 'TK-AUDIT1',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.reports.destroy', $report->code));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'hapus_laporan',
            'target_code' => 'TK-AUDIT1',
        ]);

        // Admin dapat melihat dan memfilter halaman Audit Log
        $page = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['action' => 'hapus_laporan']));
        $page->assertStatus(200);
        $page->assertSee('Audit Log Aktivitas');
        $page->assertSee('TK-AUDIT1');
        $page->assertDontSee('Pengguna berhasil masuk dengan peran');
    }

    public function test_rbac_least_privilege_untuk_petugas_dan_pimpinan(): void
    {
        $petugas = User::create([
            'name' => 'Petugas Pos 1',
            'email' => 'petugas@kampus.ac.id',
            'role' => User::ROLE_PETUGAS,
            'password' => Hash::make('petugas123'),
        ]);

        $pimpinan = User::create([
            'name' => 'Wakil Rektor',
            'email' => 'pimpinan@kampus.ac.id',
            'role' => User::ROLE_PIMPINAN,
            'password' => Hash::make('pimpinan123'),
        ]);

        $report = Report::create([
            'code' => 'TK-RBAC1',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Jaket Lab Kimia',
            'category_id' => $this->category->id,
            'description' => 'Jaket praktikum putih ukuran M',
            'location' => 'Lab Kimia',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Dina',
            'reporter_contact' => '081234567890',
        ]);

        // 1. Petugas Pos boleh kelola laporan & ubah status, tetapi dilarang hapus & buka Audit Log
        $petugasShow = $this->actingAs($petugas)->get(route('admin.reports.show', $report->code));
        $petugasShow->assertStatus(200);
        $petugasShow->assertSee('Simpan status');
        $petugasShow->assertDontSee('Hapus laporan');
        $petugasShow->assertDontSee('Audit Log');

        $this->actingAs($petugas)->get(route('admin.audit-logs.index'))->assertStatus(403);
        $this->actingAs($petugas)->delete(route('admin.reports.destroy', $report->code))->assertStatus(403);
        $this->assertDatabaseHas('reports', ['code' => 'TK-RBAC1']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'akses_ditolak', 'actor_email' => 'petugas@kampus.ac.id']);

        // 2. Login Pimpinan diarahkan ke Rekap Bulanan dan hanya memiliki akses baca
        $this->post(route('admin.login.submit'), [
            'email' => 'pimpinan@kampus.ac.id',
            'password' => 'pimpinan123',
        ])->assertRedirect(route('admin.reports.recap'));

        $this->actingAs($pimpinan)->get(route('admin.reports.recap'))->assertStatus(200);

        $pimpinanShow = $this->actingAs($pimpinan)->get(route('admin.reports.show', $report->code));
        $pimpinanShow->assertStatus(200);
        $pimpinanShow->assertSee('hanya memiliki akses baca');
        $pimpinanShow->assertDontSee('Simpan status');
        $pimpinanShow->assertDontSee('Hapus laporan');

        $this->actingAs($pimpinan)->patch(route('admin.reports.update-status', $report->code), [
            'status' => 'dikembalikan',
        ])->assertStatus(403);
        $this->actingAs($pimpinan)->delete(route('admin.reports.destroy', $report->code))->assertStatus(403);
        $this->actingAs($pimpinan)->get(route('admin.audit-logs.index'))->assertStatus(403);
        $this->assertEquals('hilang', $report->fresh()->status);
    }

    public function test_health_endpoint_dan_monitoring_alert_berfungsi(): void
    {
        $health = $this->get(route('health'));
        $health->assertStatus(200)
            ->assertJsonStructure(['status', 'service', 'database', 'db_latency_ms', 'timestamp'])
            ->assertJson(['status' => 'ok', 'database' => 'connected']);

        // Non-admin ditolak di monitoring (RBAC)
        $petugas = User::create([
            'name' => 'Petugas',
            'email' => 'petugas2@kampus.ac.id',
            'role' => User::ROLE_PETUGAS,
            'password' => Hash::make('petugas123'),
        ]);
        $this->actingAs($petugas)->get(route('admin.monitoring.index'))->assertStatus(403);

        // Simulasikan 3 percobaan login gagal dalam 1 jam -> alert aktif
        for ($i = 0; $i < 3; $i++) {
            AuditLog::record('login_gagal', 'Percobaan login gagal uji alert.', 'Auth', null, null, 'intruder@test.com');
        }

        $mon = $this->actingAs($this->admin)->get(route('admin.monitoring.index'));
        $mon->assertStatus(200);
        $mon->assertSee('Anomali Percobaan Login Gagal');

        // Simulasi alert button mencatat log
        $this->actingAs($this->admin)->post(route('admin.monitoring.test-alert'))
            ->assertSessionHas('sukses');
        $this->assertDatabaseHas('audit_logs', ['action' => 'simulasi_alert']);
    }

    public function test_backup_json_dan_restore_dengan_verifikasi_sha256(): void
    {
        $report = Report::create([
            'code' => 'TK-RESTORE1',
            'claim_pin' => '5566',
            'type' => 'lost',
            'status' => 'hilang',
            'item_name' => 'Tas Ransel Hitam Uji Backup',
            'category_id' => $this->category->id,
            'description' => 'Tas ransel hitam dengan gantungan kunci biru',
            'secret_note' => 'Ada flashdisk di saku depan',
            'location' => 'Gedung B',
            'event_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Rina',
            'reporter_role' => 'mahasiswa',
            'reporter_id_number' => '2201010888',
            'reporter_contact' => '081234560000',
        ]);

        // 1. Unduh backup JSON
        $download = $this->actingAs($this->admin)->get(route('admin.backup.download'));
        $download->assertStatus(200);
        $jsonContent = $download->getContent();
        $decoded = json_decode($jsonContent, true);
        $this->assertArrayHasKey('integrity_sha256', $decoded);
        $this->assertStringNotContainsString($this->admin->password, $jsonContent);

        // 2. Simulasi bencana: laporan terhapus dari database
        $report->delete();
        $this->assertDatabaseMissing('reports', ['code' => 'TK-RESTORE1']);

        // 3. Tolak file backup jika hash SHA-256 dimanipulasi
        $tampered = $decoded;
        $tampered['data']['reports'][0]['item_name'] = 'Data Dimanipulasi';
        $tamperedFile = UploadedFile::fake()->createWithContent('tampered.json', json_encode($tampered));
        $this->actingAs($this->admin)->post(route('admin.backup.restore'), [
            'backup_file' => $tamperedFile,
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('reports', ['code' => 'TK-RESTORE1']);

        // 4. Restore file backup asli berhasil memulihkan data
        $validFile = UploadedFile::fake()->createWithContent('backup.json', $jsonContent);
        $this->actingAs($this->admin)->post(route('admin.backup.restore'), [
            'backup_file' => $validFile,
        ])->assertSessionHas('sukses');

        $restored = Report::where('code', 'TK-RESTORE1')->first();
        $this->assertNotNull($restored);
        $this->assertEquals('Tas Ransel Hitam Uji Backup', $restored->item_name);
        $this->assertEquals('5566', $restored->claim_pin);
        $this->assertEquals('081234560000', $restored->reporter_contact);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_diunduh']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'restore_backup']);
    }

    public function test_admin_dapat_mengelola_pengguna_petugas_dan_pimpinan(): void
    {
        // Admin dapat membuka halaman Kelola Pengguna
        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('Tambah Akun Pengguna Baru');

        // Tambah akun Petugas Pos
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Petugas Pos Gerbang',
            'email' => 'petugas.baru@kampus.ac.id',
            'role' => User::ROLE_PETUGAS,
            'password' => 'rahasia123',
        ])->assertSessionHas('sukses');

        $petugasBaru = User::where('email', 'petugas.baru@kampus.ac.id')->first();
        $this->assertNotNull($petugasBaru);
        $this->assertEquals(User::ROLE_PETUGAS, $petugasBaru->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'kelola_pengguna', 'target_code' => (string) $petugasBaru->id]);

        // Petugas baru ditolak (403) mengakses Kelola Pengguna
        $this->actingAs($petugasBaru)->get(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($petugasBaru)->post(route('admin.users.store'), [
            'name' => 'Ilegal',
            'email' => 'ilegal@kampus.ac.id',
            'role' => User::ROLE_ADMIN,
            'password' => 'rahasia123',
        ])->assertStatus(403);

        // Admin dapat mengubah peran petugas -> pimpinan
        $this->actingAs($this->admin)->patch(route('admin.users.update-role', $petugasBaru), [
            'role' => User::ROLE_PIMPINAN,
        ])->assertSessionHas('sukses');
        $this->assertEquals(User::ROLE_PIMPINAN, $petugasBaru->fresh()->role);

        // Admin tidak boleh menurunkan peran atau menghapus akunnya sendiri
        $this->actingAs($this->admin)->patch(route('admin.users.update-role', $this->admin), [
            'role' => User::ROLE_PETUGAS,
        ])->assertSessionHas('error');
        $this->assertEquals(User::ROLE_ADMIN, $this->admin->fresh()->role);

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        // Admin dapat menghapus akun lain
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $petugasBaru))
            ->assertSessionHas('sukses');
        $this->assertDatabaseMissing('users', ['id' => $petugasBaru->id]);
    }
}


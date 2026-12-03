<?php

namespace Tests\Feature;

use App\Models\HargaHarian;
use App\Models\Kendaraan;
use App\Models\Pembayaran;
use App\Models\Petani;
use App\Models\Ram;
use App\Models\TiketTimbang;
use App\Models\User;
use App\Services\RamBaru;
use App\Support\RamAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Membuktikan data tiap ram terpisah penuh, dan alur dasar tetap jalan di dalam satu ram.
 */
class IsolasiRamTest extends TestCase
{
    use RefreshDatabase;

    private Ram $a;
    private Ram $b;
    private User $ownerA;
    private User $kasirA;
    private User $ownerB;
    private User $kasirB;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->a, $this->ownerA, $this->kasirA] = $this->buatRam('Ram A', 'ownera@t.test', 'kasira@t.test', 'Asia/Jakarta');
        [$this->b, $this->ownerB, $this->kasirB] = $this->buatRam('Ram B', 'ownerb@t.test', 'kasirb@t.test', 'Asia/Makassar');

        $this->admin = User::create(['ram_id' => null, 'name' => 'Admin', 'email' => 'admin@t.test', 'password' => 'password', 'role' => 'superadmin', 'is_active' => true]);
    }

    private function buatRam(string $nama, string $ownerEmail, string $kasirEmail, string $zona): array
    {
        $ram = RamBaru::buat(['nama' => $nama, 'zona_waktu' => $zona], ['name' => "Owner $nama", 'email' => $ownerEmail, 'password' => 'password']);
        $owner = User::where('email', $ownerEmail)->first();
        $kasir = RamAktif::sebagai($ram->id, fn () => User::create(['ram_id' => $ram->id, 'name' => "Kasir $nama", 'email' => $kasirEmail, 'password' => 'password', 'role' => 'kasir', 'is_active' => true]));

        return [$ram, $owner, $kasir];
    }

    private function hari(Ram $r): string
    {
        return now($r->zona_waktu)->toDateString();
    }

    private function petani(Ram $r, string $nama): Petani
    {
        return RamAktif::sebagai($r->id, fn () => Petani::create([
            'kode' => Petani::buatKode(), 'nama' => $nama, 'tipe' => 'petani', 'batas_bon' => 1000000, 'aktif' => true,
        ]));
    }

    private function kunciHarga(Ram $r, User $owner, int $harga = 2500): void
    {
        RamAktif::sebagai($r->id, fn () => HargaHarian::create([
            'tanggal' => $this->hari($r), 'harga_per_kg' => $harga, 'terkunci' => true,
            'ditetapkan_oleh' => $owner->id, 'dikunci_oleh' => $owner->id, 'dikunci_at' => now(),
        ]));
    }

    /** Alur penuh: tiket -> tara -> sortasi -> bayar. Mengembalikan [tiket, nota]. */
    private function alurPenuh(Ram $r, User $owner, User $kasir, Petani $p): array
    {
        $this->kunciHarga($r, $owner);
        $kat = RamAktif::sebagai($r->id, fn () => \App\Models\KategoriSortasi::where('nama', 'Buah mentah')->first());

        $this->actingAs($kasir)->post('/tiket', ['petani_id' => $p->id, 'bruto' => 5200])->assertRedirect();
        $tiket = RamAktif::sebagai($r->id, fn () => TiketTimbang::latest('id')->first());

        $this->actingAs($kasir)->put("/tiket/{$tiket->id}/timbang", ['bruto' => 5200, 'tara' => 1400])->assertRedirect();
        $this->actingAs($kasir)->post("/sortasi/{$tiket->id}", ['kategori' => [$kat->id]])->assertRedirect();
        $this->actingAs($kasir)->post("/kasir/{$tiket->id}", ['metode' => 'tunai'])->assertRedirect();

        $nota = RamAktif::sebagai($r->id, fn () => Pembayaran::latest('id')->first());

        return [$tiket, $nota];
    }

    public function test_query_model_hanya_melihat_ram_aktif(): void
    {
        $this->petani($this->a, 'Petani A');
        $this->petani($this->b, 'Petani B');

        $this->assertSame(['Petani A'], RamAktif::sebagai($this->a->id, fn () => Petani::pluck('nama')->all()));
        $this->assertSame(['Petani B'], RamAktif::sebagai($this->b->id, fn () => Petani::pluck('nama')->all()));
        // Tanpa ram aktif: kosong, bukan semua data (gagal-aman)
        $this->assertSame(0, RamAktif::sebagai(null, fn () => Petani::count()));
    }

    public function test_membuat_data_tanpa_ram_aktif_ditolak(): void
    {
        $this->expectException(\RuntimeException::class);
        RamAktif::sebagai(null, fn () => Petani::create(['kode' => 'X', 'nama' => 'X', 'tipe' => 'petani']));
    }

    public function test_alur_penuh_dalam_satu_ram_dan_nota_benar(): void
    {
        $p = $this->petani($this->a, 'Pak Slamet');
        [, $nota] = $this->alurPenuh($this->a, $this->ownerA, $this->kasirA, $p);

        // 3.800 kg - 3% = 3.686 kg x 2.500 = 9.215.000
        $this->assertSame('sah', $nota->status);
        $this->assertSame(3800, (int) $nota->netto);
        $this->assertSame(9215000, (int) $nota->total_dibayar);
        $this->assertSame($this->a->id, (int) $nota->ram_id);
    }

    public function test_ram_lain_tidak_bisa_membuka_tiket_nota_petani_atau_pengguna(): void
    {
        $p = $this->petani($this->a, 'Pak Slamet');
        [$tiket, $nota] = $this->alurPenuh($this->a, $this->ownerA, $this->kasirA, $p);

        foreach ([$this->ownerB, $this->kasirB] as $u) {
            $this->actingAs($u)->get("/tiket/{$tiket->id}")->assertNotFound();
            $this->actingAs($u)->get("/tiket/{$tiket->id}/timbang")->assertNotFound();
            $this->actingAs($u)->get("/nota/{$nota->id}")->assertNotFound();
            $this->actingAs($u)->get("/nota/{$nota->id}/cetak")->assertNotFound();
            $this->actingAs($u)->get("/petani/{$p->id}")->assertNotFound();
        }

        $this->actingAs($this->ownerB)->post("/nota/{$nota->id}/batal", ['alasan' => 'coba-coba'])->assertNotFound();
        $this->actingAs($this->ownerB)->get("/users/{$this->kasirA->id}/edit")->assertNotFound();
        $this->actingAs($this->ownerB)->put("/users/{$this->kasirA->id}", ['name' => 'x', 'email' => 'x@x.test', 'role' => 'kasir'])->assertNotFound();

        // data A tidak berubah
        $this->assertSame('sah', RamAktif::sebagai($this->a->id, fn () => Pembayaran::find($nota->id)->status));
    }

    public function test_daftar_halaman_ram_lain_tidak_bocor(): void
    {
        $p = $this->petani($this->a, 'NamaRahasiaA');
        $this->alurPenuh($this->a, $this->ownerA, $this->kasirA, $p);
        $this->flushSession(); // buang pesan flash "Nota NT-000001" milik sesi transaksi tadi

        foreach (['/tiket', '/nota', '/petani', '/laporan', '/audit-log', '/users', '/kendaraan', '/bon', '/tutup-kas'] as $url) {
            $res = $this->actingAs($this->ownerB)->get($url);
            $res->assertOk();
            $res->assertDontSee('NamaRahasiaA');
            $res->assertDontSee('NT-000001');
            $res->assertDontSee('kasira@t.test');
        }
    }

    public function test_form_tidak_bisa_memakai_id_milik_ram_lain(): void
    {
        $pA = $this->petani($this->a, 'Petani A');
        $this->kunciHarga($this->b, $this->ownerB);

        // petani milik ram A dipakai di tiket ram B
        $this->actingAs($this->kasirB)->post('/tiket', ['petani_id' => $pA->id, 'bruto' => 5000])->assertSessionHasErrors('petani_id');
        $this->assertSame(0, RamAktif::sebagai($this->b->id, fn () => TiketTimbang::count()));

        // bon untuk petani ram A dari ram B
        $this->actingAs($this->kasirB)->post('/bon', ['petani_id' => $pA->id, 'jumlah' => 1000])->assertSessionHasErrors('petani_id');

        // kendaraan dengan pemilik petani ram A
        $this->actingAs($this->kasirB)->post('/kendaraan', ['plat' => 'BK 1 A', 'petani_id' => $pA->id])->assertSessionHasErrors('petani_id');
    }

    public function test_nomor_dan_kode_dihitung_sendiri_per_ram(): void
    {
        $pA = $this->petani($this->a, 'A1');
        $pB = $this->petani($this->b, 'B1');
        $this->assertSame('PTN-0001', $pA->kode);
        $this->assertSame('PTN-0001', $pB->kode);

        [, $notaA] = $this->alurPenuh($this->a, $this->ownerA, $this->kasirA, $pA);
        [, $notaB] = $this->alurPenuh($this->b, $this->ownerB, $this->kasirB, $pB);
        $this->assertSame('NT-000001', $notaA->nomor_nota);
        $this->assertSame('NT-000001', $notaB->nomor_nota);
    }

    public function test_plat_yang_sama_boleh_di_dua_ram_tapi_tidak_dua_kali_di_satu_ram(): void
    {
        $this->actingAs($this->kasirA)->post('/kendaraan', ['plat' => 'BK 1234 AB'])->assertSessionHasNoErrors();
        $this->actingAs($this->kasirB)->post('/kendaraan', ['plat' => 'BK 1234 AB'])->assertSessionHasNoErrors();
        $this->actingAs($this->kasirA)->post('/kendaraan', ['plat' => 'BK 1234 AB'])->assertSessionHasErrors('plat');

        $this->assertSame(1, RamAktif::sebagai($this->a->id, fn () => Kendaraan::count()));
        $this->assertSame(1, RamAktif::sebagai($this->b->id, fn () => Kendaraan::count()));
    }

    public function test_pemilik_hanya_bisa_membuat_pengguna_di_ramnya_sendiri(): void
    {
        $this->actingAs($this->ownerA)->post('/users', [
            'name' => 'Kasir Baru', 'email' => 'baru@t.test', 'password' => 'rahasia123', 'role' => 'kasir', 'ram_id' => $this->b->id,
        ])->assertRedirect();

        $this->assertSame($this->a->id, (int) User::where('email', 'baru@t.test')->value('ram_id'));
        $this->actingAs($this->ownerA)->post('/users', ['name' => 'X', 'email' => 'x@t.test', 'password' => 'rahasia123', 'role' => 'superadmin'])->assertSessionHasErrors('role');
    }

    public function test_hak_akses_admin_platform_dan_pemilik(): void
    {
        $this->actingAs($this->ownerA)->get('/admin/ram')->assertForbidden();
        $this->actingAs($this->kasirA)->get('/admin/ram')->assertForbidden();

        $this->actingAs($this->admin)->get('/admin/ram')->assertOk()->assertSee('Ram A')->assertSee('Ram B');
        $this->actingAs($this->admin)->get('/')->assertRedirect('/admin/ram');
        $this->actingAs($this->admin)->get('/tiket')->assertRedirect('/admin/ram');
    }

    public function test_admin_membuat_ram_baru_dan_pemiliknya_bisa_login_dengan_data_kosong(): void
    {
        $this->actingAs($this->admin)->post('/admin/ram', [
            'nama' => 'Ram C', 'zona_waktu' => 'Asia/Jayapura',
            'owner_nama' => 'Pemilik C', 'owner_email' => 'ownerc@t.test', 'owner_password' => 'password123',
        ])->assertRedirect();

        $c = Ram::where('nama', 'Ram C')->first();
        $this->assertSame('RAM-003', $c->kode);

        auth()->logout();
        $this->post('/login', ['email' => 'ownerc@t.test', 'password' => 'password123'])->assertRedirect('/');
        $this->get('/petani')->assertOk()->assertDontSee('Petani A');
        $this->assertSame(6, RamAktif::sebagai($c->id, fn () => \App\Models\KategoriSortasi::count()));
    }

    public function test_admin_hanya_reset_password_pengguna_dari_ram_yang_dipilih(): void
    {
        $this->actingAs($this->admin)->put("/admin/ram/{$this->a->id}/users/{$this->ownerB->id}/password", ['password' => 'barupass123'])->assertNotFound();
        $this->actingAs($this->admin)->put("/admin/ram/{$this->a->id}/users/{$this->ownerA->id}/password", ['password' => 'barupass123'])->assertRedirect();
        $this->assertTrue(\Hash::check('barupass123', $this->ownerA->fresh()->password));
    }

    public function test_ram_nonaktif_terkunci(): void
    {
        $this->a->update(['aktif' => false]);
        $this->actingAs($this->ownerA)->get('/')->assertRedirect('/login');
    }

    public function test_semua_halaman_utama_tampil_tanpa_error(): void
    {
        $p = $this->petani($this->a, 'Pak Slamet');
        [$tiket, $nota] = $this->alurPenuh($this->a, $this->ownerA, $this->kasirA, $p);

        $owner = ['/', '/tiket', '/tiket/create', "/tiket/{$tiket->id}", '/sortasi', '/nota', "/nota/{$nota->id}", "/nota/{$nota->id}/cetak",
            '/bon', '/tutup-kas', '/petani', '/petani/create', "/petani/{$p->id}", '/kendaraan', '/harga', '/kategori', '/laporan', '/kpi',
            '/pemeriksaan', '/audit-log', '/users', '/users/create', '/pengaturan', '/akun'];
        foreach ($owner as $url) {
            $this->actingAs($this->ownerA)->get($url)->assertOk();
        }
        foreach (['/', '/tiket', '/sortasi', '/kasir', '/nota', '/bon', '/tutup-kas', '/petani', '/kendaraan'] as $url) {
            $this->actingAs($this->kasirA)->get($url)->assertOk();
        }
        foreach (['/admin/ram', '/admin/ram/create', "/admin/ram/{$this->a->id}", "/admin/ram/{$this->a->id}/edit", '/akun'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }
}

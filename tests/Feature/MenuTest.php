<?php

namespace Tests\Feature;

use App\Models\MasterMenuModels;
use App\Models\UserModels;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private UserModels $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('menus.index'))->assertRedirect(route('login'));
    }

    public function test_menu_tersimpan_huruf_besar_dengan_pelaku_dan_riwayat(): void
    {
        $menu = $this->createMenu(['menu_code' => 'ks-01', 'name' => 'Kopi Susu']);

        $this->assertSame('KS-01', $menu->menu_code);
        $this->assertSame('KOPI SUSU', $menu->name);
        $this->assertSame('18000.00', $menu->selling_price);
        $this->assertTrue($menu->is_active);
        $this->assertSame($this->owner->id, $menu->created_by_user_id);
        $this->assertStringStartsWith('MN-' . Carbon::now('Asia/Jakarta')->format('Ymd') . '-', $menu->master_menu_code);

        $this->assertDatabaseHas('riwayat_master_menu', [
            'master_menu_code' => $menu->master_menu_code,
            'action' => 'created',
            'user_name' => 'Pemilik Tes',
        ]);
    }

    public function test_kirim_ganda_dengan_token_sama_hanya_menyimpan_satu_menu(): void
    {
        $payload = $this->payload();

        $this->actingAs($this->owner)->postJson(route('menus.store'), $payload)->assertOk();

        $this->actingAs($this->owner)
            ->postJson(route('menus.store'), $payload)
            ->assertOk()
            ->assertJson(['status' => true, 'redirect' => route('menus.index')]);

        $this->assertSame(1, MasterMenuModels::count());
        $this->assertSame(1, DB::table('riwayat_master_menu')->count());
    }

    public function test_kode_dan_nama_yang_sama_ditolak(): void
    {
        $this->createMenu();

        $this->actingAs($this->owner)
            ->postJson(route('menus.store'), $this->payload(['name' => 'Es Kopi']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('menu_code');

        $this->actingAs($this->owner)
            ->postJson(route('menus.store'), $this->payload(['menu_code' => 'KS-02', 'name' => 'kopi susu']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->assertSame(1, MasterMenuModels::count());
    }

    public function test_harga_jual_hanya_angka_bulat_dan_lebih_dari_nol(): void
    {
        foreach (['0', 'abc', '18.000', '18000,5', '-5'] as $invalid) {
            $this->actingAs($this->owner)
                ->postJson(route('menus.store'), $this->payload(['selling_price' => $invalid]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('selling_price');
        }

        $this->assertSame(0, MasterMenuModels::count());
    }

    public function test_mengubah_harga_jual_mencatat_riwayat_dan_tanpa_perubahan_tidak(): void
    {
        $menu = $this->createMenu();

        $this->actingAs($this->owner)
            ->putJson(route('menus.update', $menu), [
                'menu_code' => 'KS-01',
                'name' => 'Kopi Susu',
                'selling_price' => '20000',
            ])
            ->assertOk();

        $this->assertSame('20000.00', $menu->fresh()->selling_price);

        $this->assertDatabaseHas('riwayat_master_menu', [
            'master_menu_code' => $menu->master_menu_code,
            'action' => 'updated',
        ]);

        $this->actingAs($this->owner)
            ->putJson(route('menus.update', $menu), [
                'menu_code' => 'KS-01',
                'name' => 'Kopi Susu',
                'selling_price' => '20000',
            ])
            ->assertOk()
            ->assertJson(['message' => 'Tidak ada perubahan.']);

        $this->assertSame(2, DB::table('riwayat_master_menu')->count());
    }

    public function test_menu_dinonaktifkan_dan_diaktifkan_kembali_dengan_riwayat(): void
    {
        $menu = $this->createMenu();

        $this->actingAs($this->owner)->postJson(route('menus.deactivate', $menu))->assertOk();
        $this->assertFalse($menu->fresh()->is_active);

        $this->actingAs($this->owner)->postJson(route('menus.activate', $menu))->assertOk();
        $this->assertTrue($menu->fresh()->is_active);

        $this->assertDatabaseHas('riwayat_master_menu', ['master_menu_code' => $menu->master_menu_code, 'action' => 'deactivated']);
        $this->assertDatabaseHas('riwayat_master_menu', ['master_menu_code' => $menu->master_menu_code, 'action' => 'activated']);
    }

    public function test_daftar_menu_menyaring_status(): void
    {
        $aktif = $this->createMenu();
        $nonaktif = $this->createMenu(['menu_code' => 'ES-01', 'name' => 'Es Kopi']);
        $this->actingAs($this->owner)->postJson(route('menus.deactivate', $nonaktif));

        $this->actingAs($this->owner)->get(route('menus.index'))
            ->assertOk()->assertSee('KOPI SUSU')->assertDontSee('ES KOPI');

        $this->actingAs($this->owner)->get(route('menus.index', ['status' => 'all']))
            ->assertSee('KOPI SUSU')->assertSee('ES KOPI');
    }

    public function test_halaman_catat_detail_dan_ubah_tampil(): void
    {
        $menu = $this->createMenu();

        $this->actingAs($this->owner)->get(route('menus.create'))->assertOk()->assertSee('Tambah Menu');
        $this->actingAs($this->owner)->get(route('menus.show', $menu))->assertOk()->assertSee('Resep per gelas');
        $this->actingAs($this->owner)->get(route('menus.edit', $menu))->assertOk()->assertSee('Simpan Perubahan');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'form_token' => Str::random(40),
            'menu_code' => 'KS-01',
            'name' => 'Kopi Susu',
            'selling_price' => '18000',
        ], $override);
    }

    private function createMenu(array $override = []): MasterMenuModels
    {
        $payload = $this->payload($override);

        $this->actingAs($this->owner)
            ->postJson(route('menus.store'), $payload)
            ->assertOk()
            ->assertJson(['status' => true]);

        return MasterMenuModels::query()
            ->where('menu_code', Str::upper($payload['menu_code']))
            ->firstOrFail();
    }
}

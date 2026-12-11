<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Models\TrxPurchaseModels;
use App\Models\UserModels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class IngredientTest extends TestCase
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
        $this->get(route('ingredients.index'))->assertRedirect(route('login'));
    }

    public function test_daftar_bahan_menampilkan_yang_aktif_saja_kecuali_filter_semua(): void
    {
        $this->makeIngredient('AKTIF-A', 'Bahan Aktif', 'gram');
        $this->makeIngredient('NONAKTIF-B', 'Bahan Nonaktif', 'gram', 'raw', null, false);

        $this->actingAs($this->owner)
            ->get(route('ingredients.index'))
            ->assertOk()
            ->assertSee('Bahan Aktif')
            ->assertDontSee('Bahan Nonaktif');

        $this->actingAs($this->owner)
            ->get(route('ingredients.index', ['status' => 'all']))
            ->assertSee('Bahan Aktif')
            ->assertSee('Bahan Nonaktif');
    }

    public function test_menambah_bahan_mentah_tersimpan_dengan_pelaku_dan_riwayat(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload(['ingredient_code' => 'bj-kopi']))
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('master_ingredient', [
            'ingredient_code' => 'BJ-KOPI',
            'name' => 'BIJI KOPI',
            'type' => 'raw',
            'created_by_user_id' => $this->owner->id,
            'updated_by_user_id' => $this->owner->id,
        ]);

        $this->assertDatabaseHas('riwayat_master_ingredient', [
            'ingredient_code' => 'BJ-KOPI',
            'action' => 'created',
            'user_id' => $this->owner->id,
            'user_name' => 'Pemilik Tes',
        ]);

        $ingredient = MasterIngredientModels::firstOrFail();

        $this->actingAs($this->owner)
            ->get(route('ingredients.show', $ingredient))
            ->assertOk()
            ->assertSee('BIJI KOPI')
            ->assertSee('Riwayat perubahan');
    }

    public function test_kirim_ganda_dengan_token_sama_hanya_menyimpan_satu_bahan(): void
    {
        $payload = $this->payload();

        $this->actingAs($this->owner)->postJson(route('ingredients.store'), $payload);

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $payload)
            ->assertOk()
            ->assertJson([
                'status' => true,
                'redirect' => route('ingredients.index'),
            ]);

        $this->assertSame(1, MasterIngredientModels::count());
        $this->assertSame(1, DB::table('riwayat_master_ingredient')->count());
    }

    public function test_kode_dan_nama_tidak_boleh_kembar_tanpa_membedakan_huruf(): void
    {
        $this->makeIngredient('SUSU', 'Susu', 'ml');

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload(['ingredient_code' => 'SUSU-2', 'name' => 'susu']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload(['ingredient_code' => 'susu', 'name' => 'Susu Baru']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('ingredient_code');

        $this->assertSame(1, MasterIngredientModels::count());
    }

    public function test_bahan_olahan_wajib_punya_bahan_sumber(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload([
                'ingredient_code' => 'BK-GILING',
                'name' => 'Bubuk Kopi',
                'type' => 'processed',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('source_master_ingredient_code');
    }

    public function test_bahan_olahan_berhasil_dibuat_dengan_sumber_bahan_mentah(): void
    {
        $raw = $this->makeIngredient('BJ-KOPI', 'Biji Kopi', 'gram');

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload([
                'ingredient_code' => 'BK-GILING',
                'name' => 'Bubuk Kopi',
                'type' => 'processed',
                'source_master_ingredient_code' => $raw->master_ingredient_code,
            ]))
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('master_ingredient', [
            'ingredient_code' => 'BK-GILING',
            'type' => 'processed',
            'source_master_ingredient_code' => $raw->master_ingredient_code,
        ]);
    }

    public function test_sumber_bahan_olahan_harus_bahan_mentah(): void
    {
        $raw = $this->makeIngredient('BJ-KOPI', 'Biji Kopi', 'gram');
        $processed = $this->makeIngredient('BK-GILING', 'Bubuk Kopi', 'gram', 'processed', $raw);

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload([
                'ingredient_code' => 'BK-HALUS',
                'name' => 'Bubuk Halus',
                'type' => 'processed',
                'source_master_ingredient_code' => $processed->master_ingredient_code,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('source_master_ingredient_code');
    }

    public function test_satuan_terkunci_setelah_bahan_dipakai_tetapi_nama_boleh_diubah(): void
    {
        $ingredient = $this->makeIngredient('GULA', 'Gula', 'gram');

        TrxPurchaseModels::create([
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'purchased_at' => '2026-12-01',
            'quantity' => '1000',
            'total_price' => '18000',
        ]);

        $this->actingAs($this->owner)
            ->putJson(route('ingredients.update', $ingredient), [
                'ingredient_code' => 'GULA',
                'name' => 'Gula',
                'unit' => 'ml',
                'type' => 'raw',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('unit');

        $this->assertSame('gram', $ingredient->fresh()->unit);

        $this->actingAs($this->owner)
            ->putJson(route('ingredients.update', $ingredient), [
                'ingredient_code' => 'GULA',
                'name' => 'Gula Pasir',
                'unit' => 'gram',
                'type' => 'raw',
            ])
            ->assertOk()
            ->assertJson([
                'status' => true,
                'redirect' => route('ingredients.show', $ingredient),
            ]);

        $this->assertSame('GULA PASIR', $ingredient->fresh()->name);
        $this->assertDatabaseHas('riwayat_master_ingredient', [
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'action' => 'updated',
            'user_id' => $this->owner->id,
        ]);
    }

    public function test_bahan_yang_dipakai_menu_aktif_tidak_bisa_dinonaktifkan(): void
    {
        $ingredient = $this->makeIngredient('SUSU', 'Susu', 'ml');
        $menu = MasterMenuModels::create([
            'menu_code' => 'KS-01',
            'name' => 'Kopi Susu',
            'selling_price' => '18000',
        ]);
        MasterRecipeItemModels::create([
            'master_menu_code' => $menu->master_menu_code,
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'quantity' => '150',
        ]);

        $response = $this->actingAs($this->owner)
            ->postJson(route('ingredients.deactivate', $ingredient))
            ->assertStatus(422)
            ->assertJson(['status' => false]);

        $this->assertStringContainsString('Kopi Susu', $response->json('message'));
        $this->assertTrue($ingredient->fresh()->is_active);

        $menu->update(['is_active' => false]);

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.deactivate', $ingredient))
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertFalse($ingredient->fresh()->is_active);
        $this->assertDatabaseHas('riwayat_master_ingredient', [
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'action' => 'deactivated',
        ]);
    }

    public function test_bahan_yang_sudah_dipakai_tidak_bisa_dihapus_tetapi_yang_belum_bisa(): void
    {
        $used = $this->makeIngredient('GULA', 'Gula', 'gram');
        TrxPurchaseModels::create([
            'master_ingredient_code' => $used->master_ingredient_code,
            'purchased_at' => '2026-12-01',
            'quantity' => '1000',
            'total_price' => '18000',
        ]);
        $unused = $this->makeIngredient('SALAH', 'Bahan Salah Input', 'pcs');

        $this->actingAs($this->owner)
            ->deleteJson(route('ingredients.destroy', $used))
            ->assertStatus(422)
            ->assertJson(['status' => false]);

        $this->assertDatabaseHas('master_ingredient', ['ingredient_code' => 'GULA']);

        $code = $unused->master_ingredient_code;

        $this->actingAs($this->owner)
            ->deleteJson(route('ingredients.destroy', $unused))
            ->assertOk()
            ->assertJson([
                'status' => true,
                'redirect' => route('ingredients.index'),
            ]);

        $this->assertDatabaseMissing('master_ingredient', ['master_ingredient_code' => $code]);
        $this->assertDatabaseHas('riwayat_master_ingredient', [
            'master_ingredient_code' => $code,
            'action' => 'deleted',
        ]);
    }

    public function test_bahan_olahan_tidak_bisa_diaktifkan_jika_sumbernya_nonaktif(): void
    {
        $raw = $this->makeIngredient('BJ-KOPI', 'Biji Kopi', 'gram', 'raw', null, false);
        $processed = $this->makeIngredient('BK-GILING', 'Bubuk Kopi', 'gram', 'processed', $raw, false);

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.activate', $processed))
            ->assertStatus(422)
            ->assertJson(['status' => false]);

        $this->assertFalse($processed->fresh()->is_active);

        $this->actingAs($this->owner)->postJson(route('ingredients.activate', $raw));

        $this->actingAs($this->owner)
            ->postJson(route('ingredients.activate', $processed))
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertTrue($processed->fresh()->is_active);
    }

    public function test_bahan_yang_tidak_ada_mengembalikan_404_json(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('ingredients.activate', 'BH-TIDAK-ADA'))
            ->assertStatus(404)
            ->assertJson(['status' => false]);
    }

    public function test_kode_dan_nama_disimpan_dalam_huruf_kapital(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('ingredients.store'), $this->payload([
                'ingredient_code' => 'bj-kopi',
                'name' => '  biji kopi arabika ',
            ]))
            ->assertOk();

        $this->assertDatabaseHas('master_ingredient', [
            'ingredient_code' => 'BJ-KOPI',
            'name' => 'BIJI KOPI ARABIKA',
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'form_token' => Str::random(40),
            'ingredient_code' => 'BJ-KOPI',
            'name' => 'BIJI KOPI',
            'unit' => 'gram',
            'type' => 'raw',
        ], $override);
    }

    private function makeIngredient(
        string $code,
        string $name,
        string $unit,
        string $type = 'raw',
        ?MasterIngredientModels $source = null,
        bool $active = true
    ): MasterIngredientModels {
        return MasterIngredientModels::create([
            'ingredient_code' => $code,
            'name' => $name,
            'unit' => $unit,
            'type' => $type,
            'source_master_ingredient_code' => $source?->master_ingredient_code,
            'is_active' => $active,
        ]);
    }
}
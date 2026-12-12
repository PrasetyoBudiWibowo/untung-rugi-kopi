<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Models\TrxPurchaseModels;
use App\Models\UserModels;
use App\Services\MenuCostCalculatorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecipeTest extends TestCase
{
    use RefreshDatabase;

    private UserModels $owner;

    private MasterIngredientModels $gula;

    private MasterMenuModels $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);

        $this->gula = $this->makeIngredient('GULA', 'Gula Pasir', 'gram');

        // Gula: 1.000 gram Rp20.000 = Rp20 per gram
        TrxPurchaseModels::create([
            'trx_purchase_code' => $this->testCode('PB'),
            'master_ingredient_code' => $this->gula->master_ingredient_code,
            'purchased_at' => Carbon::now('Asia/Jakarta')->toDateString(),
            'quantity' => '1000',
            'total_price' => '20000',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->owner)->postJson(route('menus.store'), [
            'form_token' => Str::random(40),
            'menu_code' => 'KS-01',
            'name' => 'Kopi Susu',
            'selling_price' => '18000',
        ])->assertOk();

        $this->menu = MasterMenuModels::firstOrFail();
    }

    public function test_bahan_ditambahkan_ke_resep_dengan_riwayat(): void
    {
        $item = $this->addItem($this->gula, '15');

        $this->assertSame('15.000', $item->quantity);
        $this->assertTrue($item->is_active);
        $this->assertStringStartsWith('RS-' . Carbon::now('Asia/Jakarta')->format('Ymd') . '-', $item->master_recipe_item_code);

        $this->assertDatabaseHas('riwayat_master_recipe_item', [
            'master_recipe_item_code' => $item->master_recipe_item_code,
            'action' => 'created',
            'ingredient_name' => 'Gula Pasir',
            'menu_name' => 'KOPI SUSU',
            'user_name' => 'Pemilik Tes',
        ]);
    }

    public function test_kirim_ganda_dengan_token_sama_hanya_menyimpan_satu_bahan_resep(): void
    {
        $payload = $this->payload($this->gula, '15');

        $this->actingAs($this->owner)->postJson(route('recipe-items.store', $this->menu->master_menu_code), $payload)->assertOk();
        $this->actingAs($this->owner)->postJson(route('recipe-items.store', $this->menu->master_menu_code), $payload)->assertOk();

        $this->assertSame(1, MasterRecipeItemModels::count());
        $this->assertSame(1, DB::table('riwayat_master_recipe_item')->count());
    }

    public function test_bahan_yang_sama_tidak_bisa_ditambahkan_dua_kali(): void
    {
        $this->addItem($this->gula, '15');

        $this->actingAs($this->owner)
            ->postJson(route('recipe-items.store', $this->menu->master_menu_code), $this->payload($this->gula, '5'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('master_ingredient_code');

        $this->assertSame(1, MasterRecipeItemModels::count());
    }

    public function test_bahan_nonaktif_tidak_bisa_masuk_resep(): void
    {
        $nonaktif = $this->makeIngredient('LAMA', 'Bahan Lama', 'gram', false);

        $this->actingAs($this->owner)
            ->postJson(route('recipe-items.store', $this->menu->master_menu_code), $this->payload($nonaktif, '5'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('master_ingredient_code');
    }

    public function test_jumlah_memakai_koma_desimal_dan_menolak_titik_dan_nol(): void
    {
        foreach (['1.5', '1.000', 'abc', '0', '0,000'] as $invalid) {
            $this->actingAs($this->owner)
                ->postJson(route('recipe-items.store', $this->menu->master_menu_code), $this->payload($this->gula, $invalid))
                ->assertStatus(422)
                ->assertJsonValidationErrors('quantity');
        }

        $this->assertSame(0, MasterRecipeItemModels::count());
    }

    public function test_modal_menu_dihitung_dari_resep(): void
    {
        $this->addItem($this->gula, '15');

        $cost = app(MenuCostCalculatorService::class)->calculateMenu($this->menu->fresh());

        // 15 gram x Rp20 = Rp300; harga jual Rp18.000
        $this->assertTrue($cost['is_complete']);
        $this->assertSame('300.0000', $cost['total_cost']);
        $this->assertSame('17700.0000', $cost['profit']);
        $this->assertSame('98.33', $cost['profit_percent']);
        $this->assertFalse($cost['is_loss']);
    }

    public function test_mengubah_jumlah_mengubah_modal_dan_mencatat_riwayat(): void
    {
        $item = $this->addItem($this->gula, '15');

        $this->actingAs($this->owner)
            ->putJson(route('recipe-items.update', $item), ['quantity' => '30'])
            ->assertOk();

        $cost = app(MenuCostCalculatorService::class)->calculateMenu($this->menu->fresh());
        $this->assertSame('600.0000', $cost['total_cost']);

        $this->assertDatabaseHas('riwayat_master_recipe_item', [
            'master_recipe_item_code' => $item->master_recipe_item_code,
            'action' => 'updated',
        ]);

        $this->actingAs($this->owner)
            ->putJson(route('recipe-items.update', $item), ['quantity' => '30'])
            ->assertOk()
            ->assertJson(['message' => 'Tidak ada perubahan.']);

        $this->assertSame(2, DB::table('riwayat_master_recipe_item')->count());
    }

    public function test_bahan_dilepas_tidak_dihitung_dan_bisa_dipasang_kembali(): void
    {
        $item = $this->addItem($this->gula, '15');

        $this->actingAs($this->owner)->postJson(route('recipe-items.deactivate', $item))->assertOk();
        $this->assertFalse($item->fresh()->is_active);

        $cost = app(MenuCostCalculatorService::class)->calculateMenu($this->menu->fresh());
        $this->assertFalse($cost['is_complete']);
        $this->assertContains('Resep belum diisi', $cost['issues']);

        $this->actingAs($this->owner)
            ->putJson(route('recipe-items.update', $item), ['quantity' => '20'])
            ->assertStatus(422);

        $this->actingAs($this->owner)->postJson(route('recipe-items.activate', $item))->assertOk();

        $cost = app(MenuCostCalculatorService::class)->calculateMenu($this->menu->fresh());
        $this->assertSame('300.0000', $cost['total_cost']);

        $this->assertDatabaseHas('riwayat_master_recipe_item', ['master_recipe_item_code' => $item->master_recipe_item_code, 'action' => 'deactivated']);
        $this->assertDatabaseHas('riwayat_master_recipe_item', ['master_recipe_item_code' => $item->master_recipe_item_code, 'action' => 'activated']);
    }

    public function test_bahan_yang_dilepas_tidak_bisa_ditambahkan_ulang_lewat_formulir_tambah(): void
    {
        $item = $this->addItem($this->gula, '15');
        $this->actingAs($this->owner)->postJson(route('recipe-items.deactivate', $item))->assertOk();

        $this->actingAs($this->owner)
            ->postJson(route('recipe-items.store', $this->menu->master_menu_code), $this->payload($this->gula, '10'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('master_ingredient_code');

        $this->assertSame(1, MasterRecipeItemModels::count());
    }

    public function test_menu_rugi_terdeteksi_di_detail(): void
    {
        $this->addItem($this->gula, '2000');

        $cost = app(MenuCostCalculatorService::class)->calculateMenu($this->menu->fresh());

        // 2.000 gram x Rp20 = Rp40.000 > Rp18.000
        $this->assertTrue($cost['is_loss']);

        $this->actingAs($this->owner)
            ->get(route('menus.show', $this->menu))
            ->assertOk()
            ->assertSee('rugi');
    }

    public function test_halaman_tambah_dan_ubah_resep_tampil(): void
    {
        $item = $this->addItem($this->gula, '15');

        $this->actingAs($this->owner)->get(route('recipe-items.create', $this->menu))
            ->assertOk()->assertSee('Tambah Bahan ke Resep');

        $this->actingAs($this->owner)->get(route('recipe-items.edit', $item))
            ->assertOk()->assertSee('Simpan Perubahan');
    }

    private function payload(MasterIngredientModels $ingredient, string $quantity): array
    {
        return [
            'form_token' => Str::random(40),
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'quantity' => $quantity,
        ];
    }

    private function addItem(MasterIngredientModels $ingredient, string $quantity): MasterRecipeItemModels
    {
        $this->actingAs($this->owner)
            ->postJson(route('recipe-items.store', $this->menu->master_menu_code), $this->payload($ingredient, $quantity))
            ->assertOk()
            ->assertJson(['status' => true]);

        return MasterRecipeItemModels::query()
            ->where('master_ingredient_code', $ingredient->master_ingredient_code)
            ->firstOrFail();
    }

    private function makeIngredient(string $code, string $name, string $unit, bool $active = true): MasterIngredientModels
    {
        return MasterIngredientModels::create([
            'master_ingredient_code' => $this->testCode('BH'),
            'ingredient_code' => $code,
            'name' => $name,
            'unit' => $unit,
            'type' => 'raw',
            'is_active' => $active,
        ]);
    }
}

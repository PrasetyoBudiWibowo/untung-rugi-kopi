<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Models\TrxProcessingBatchModels;
use App\Models\TrxPurchaseModels;
use App\Models\UserModels;
use App\Services\MenuCostCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuCostCalculationTest extends TestCase
{
    use RefreshDatabase;

    private MenuCostCalculatorService $calculator;

    private UserModels $owner;

    private MasterIngredientModels $bijiKopi;

    private MasterIngredientModels $bubukKopi;

    private MasterMenuModels $kopiSusu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = app(MenuCostCalculatorService::class);

        $this->owner = UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);
        $this->actingAs($this->owner);

        $this->bijiKopi = $this->makeIngredient('BJ-KOPI', 'Biji Kopi', 'gram');
        $susu = $this->makeIngredient('SUSU', 'Susu', 'ml');
        $gula = $this->makeIngredient('GULA', 'Gula', 'gram');
        $gelas = $this->makeIngredient('GELAS', 'Gelas Plastik', 'pcs');
        $this->bubukKopi = $this->makeIngredient('BK-GILING', 'Bubuk Kopi', 'gram', 'processed', $this->bijiKopi);

        $this->makePurchase($this->bijiKopi, '2026-12-01', '1000', '200000');
        $this->makePurchase($susu, '2026-12-01', '1000', '20000');
        $this->makePurchase($gula, '2026-12-01', '1000', '18000');
        $this->makePurchase($gelas, '2026-12-01', '50', '25000');
        $this->makeBatch($this->bubukKopi, '2026-12-02', '1000', '950');

        $this->kopiSusu = $this->makeMenu('KS-01', 'Kopi Susu', '18000');
        $this->addRecipeItem($this->kopiSusu, $this->bubukKopi, '18');
        $this->addRecipeItem($this->kopiSusu, $susu, '150');
        $this->addRecipeItem($this->kopiSusu, $gula, '15');
        $this->addRecipeItem($this->kopiSusu, $gelas, '1');
    }

    public function test_biaya_bahan_olahan_dibagi_berat_hasil_bukan_berat_awal(): void
    {
        $result = $this->calculator->unitCostOf($this->bubukKopi);

        $this->assertSame('210.5263157895', $result['cost']);
        $this->assertNull($result['reason']);
    }

    public function test_modal_per_gelas_kopi_susu_sesuai_contoh_soal(): void
    {
        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertTrue($result['is_complete']);
        $this->assertFalse($result['is_loss']);
        $this->assertCount(4, $result['items']);

        $this->assertSame('3789.4737', $result['items'][0]['line_cost']); // bubuk kopi
        $this->assertSame('3000.0000', $result['items'][1]['line_cost']); // susu
        $this->assertSame('270.0000', $result['items'][2]['line_cost']);  // gula
        $this->assertSame('500.0000', $result['items'][3]['line_cost']);  // gelas

        $this->assertSame('7559.4737', $result['total_cost']);
        $this->assertSame('18000.0000', $result['selling_price']);
        $this->assertSame('10440.5263', $result['profit']);
        $this->assertSame('58.00', $result['profit_percent']);
    }

    public function test_modal_menyesuaikan_otomatis_saat_ada_pembelian_baru(): void
    {
        $this->makePurchase($this->bijiKopi, '2026-12-05', '1000', '220000');

        $unitCost = $this->calculator->unitCostOf($this->bubukKopi);
        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertSame('231.5789473684', $unitCost['cost']);
        $this->assertSame('7938.4211', $result['total_cost']);
        $this->assertSame('10061.5789', $result['profit']);
        $this->assertSame('55.90', $result['profit_percent']);
    }

    public function test_pembelian_bertanggal_lebih_lama_tidak_dianggap_terakhir(): void
    {
        $this->makePurchase($this->bijiKopi, '2026-12-05', '1000', '220000');

        // Diinput belakangan, tetapi tanggal belinya lebih lama.
        $this->makePurchase($this->bijiKopi, '2026-11-01', '1000', '100000');

        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertSame('7938.4211', $result['total_cost']);
    }

    public function test_modal_menyesuaikan_otomatis_saat_ada_pengolahan_baru(): void
    {
        $this->makeBatch($this->bubukKopi, '2026-12-10', '1000', '900');

        $unitCost = $this->calculator->unitCostOf($this->bubukKopi);
        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertSame('222.2222222222', $unitCost['cost']);
        $this->assertSame('4000.0000', $result['items'][0]['line_cost']);
        $this->assertSame('7770.0000', $result['total_cost']);
        $this->assertSame('10230.0000', $result['profit']);
        $this->assertSame('56.83', $result['profit_percent']);
    }

    public function test_pembelian_yang_dibatalkan_diabaikan(): void
    {
        $purchase = $this->makePurchase($this->bijiKopi, '2026-12-05', '1000', '220000');
        $this->assertSame('7938.4211', $this->calculator->calculateMenu($this->kopiSusu)['total_cost']);

        $purchase->update([
            'status' => TrxPurchaseModels::STATUS_CANCELLED,
            'cancelled_by_user_id' => $this->owner->id,
            'cancelled_at' => now(),
            'cancel_reason' => 'Salah input harga',
        ]);

        $this->assertSame('7559.4737', $this->calculator->calculateMenu($this->kopiSusu)['total_cost']);
    }

    public function test_menu_yang_rugi_terdeteksi(): void
    {
        $this->kopiSusu->update(['selling_price' => '5000']);

        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertTrue($result['is_loss']);
        $this->assertSame('-2559.4737', $result['profit']);
        $this->assertSame('-51.19', $result['profit_percent']);
    }

    public function test_modal_tidak_lengkap_jika_bahan_belum_punya_pembelian(): void
    {
        $sirup = $this->makeIngredient('SIRUP', 'Sirup', 'ml');
        $this->addRecipeItem($this->kopiSusu, $sirup, '10');

        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertFalse($result['is_complete']);
        $this->assertNull($result['total_cost']);
        $this->assertNull($result['profit']);
        $this->assertNull($result['profit_percent']);
        $this->assertFalse($result['is_loss']);
        $this->assertContains('Sirup: belum ada pembelian', $result['issues']);
    }

    public function test_bahan_olahan_tanpa_catatan_pengolahan_ditandai(): void
    {
        $bubukKasar = $this->makeIngredient('BK-KASAR', 'Bubuk Kasar', 'gram', 'processed', $this->bijiKopi);
        $this->addRecipeItem($this->kopiSusu, $bubukKasar, '5');

        $result = $this->calculator->calculateMenu($this->kopiSusu);

        $this->assertFalse($result['is_complete']);
        $this->assertContains('Bubuk Kasar: belum ada catatan pengolahan', $result['issues']);
    }

    public function test_menu_tanpa_resep_ditandai_belum_lengkap(): void
    {
        $menuKosong = $this->makeMenu('KOSONG', 'Menu Kosong', '10000');

        $result = $this->calculator->calculateMenu($menuKosong);

        $this->assertFalse($result['is_complete']);
        $this->assertNull($result['total_cost']);
        $this->assertContains('Resep belum diisi', $result['issues']);
    }

    private function makeIngredient(
        string $code,
        string $name,
        string $unit,
        string $type = 'raw',
        ?MasterIngredientModels $source = null
    ): MasterIngredientModels {
        return MasterIngredientModels::create([
            'master_ingredient_code' => $this->testCode('BH'),
            'ingredient_code' => $code,
            'name' => $name,
            'unit' => $unit,
            'type' => $type,
            'source_master_ingredient_code' => $source?->master_ingredient_code,
        ]);
    }

    private function makePurchase(
        MasterIngredientModels $ingredient,
        string $date,
        string $quantity,
        string $totalPrice
    ): TrxPurchaseModels {
        return TrxPurchaseModels::create([
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'trx_purchase_code' => $this->testCode('PB'),
            'purchased_at' => $date,
            'quantity' => $quantity,
            'total_price' => $totalPrice,
        ]);
    }

    private function makeBatch(
        MasterIngredientModels $ingredient,
        string $date,
        string $inputQuantity,
        string $outputQuantity
    ): TrxProcessingBatchModels {
        return TrxProcessingBatchModels::create([
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'trx_processing_batch_code' => $this->testCode('PG'),
            'processed_at' => $date,
            'input_quantity' => $inputQuantity,
            'output_quantity' => $outputQuantity,
        ]);
    }

    private function makeMenu(string $code, string $name, string $sellingPrice): MasterMenuModels
    {
        return MasterMenuModels::create([
            'master_menu_code' => $this->testCode('MN'),
            'menu_code' => $code,
            'name' => $name,
            'selling_price' => $sellingPrice,
        ]);
    }

    private function addRecipeItem(
        MasterMenuModels $menu,
        MasterIngredientModels $ingredient,
        string $quantity
    ): MasterRecipeItemModels {
        return MasterRecipeItemModels::create([
            'master_menu_code' => $menu->master_menu_code,
            'master_recipe_item_code' => $this->testCode('RS'),
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'quantity' => $quantity,
        ]);
    }
}

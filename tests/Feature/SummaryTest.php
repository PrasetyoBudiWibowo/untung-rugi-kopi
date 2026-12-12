<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Models\TrxPurchaseModels;
use App\Models\UserModels;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    private UserModels $owner;

    private MasterIngredientModels $gula;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);

        // Gula: 1.000 gram Rp20.000 = Rp20 per gram
        $this->gula = $this->makeIngredient('GULA', 'GULA PASIR');
        $this->makePurchase($this->gula, '1000', '20000');
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_beranda_kosong_menampilkan_petunjuk_awal(): void
    {
        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Belum ada menu aktif');
    }

    public function test_urutan_rugi_dulu_lalu_data_belum_lengkap_lalu_untung(): void
    {
        $this->makeMenu('MENU UNTUNG', '18000', [[$this->gula, '15']]);
        $this->makeMenu('MENU RUGI', '5000', [[$this->gula, '500']]);

        $tanpaPembelian = $this->makeIngredient('SUSU', 'SUSU SEGAR');
        $this->makeMenu('MENU BELUM LENGKAP', '15000', [[$tanpaPembelian, '150']]);

        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['MENU RUGI', 'MENU BELUM LENGKAP', 'MENU UNTUNG'])
            ->assertSee('belum ada pembelian');
    }

    public function test_angka_untung_rugi_dan_persen_benar(): void
    {
        $this->makeMenu('MENU UNTUNG', '18000', [[$this->gula, '15']]);
        $this->makeMenu('MENU RUGI', '5000', [[$this->gula, '500']]);

        $response = $this->actingAs($this->owner)->get(route('home'))->assertOk();

        // Untung: modal 300, untung 17.700 (98,33%). Rugi: modal 10.000, rugi 5.000 (-100,00%).
        $response->assertSee('98,33%');
        $response->assertSee('-100,00%');
        $response->assertSee('Rp&nbsp;17.700,00', false);
        $response->assertSee('Rp&nbsp;-5.000,00', false);
    }

    public function test_filter_hanya_menampilkan_menu_rugi(): void
    {
        $this->makeMenu('MENU UNTUNG', '18000', [[$this->gula, '15']]);
        $this->makeMenu('MENU RUGI', '5000', [[$this->gula, '500']]);

        $this->actingAs($this->owner)
            ->get(route('home', ['status' => 'loss']))
            ->assertOk()
            ->assertSee('MENU RUGI')
            ->assertDontSee('MENU UNTUNG');
    }

    public function test_menu_nonaktif_tidak_ditampilkan(): void
    {
        $menu = $this->makeMenu('MENU LAMA', '18000', [[$this->gula, '15']]);
        $menu->update(['is_active' => false]);

        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('MENU LAMA');
    }

    public function test_saran_harga_jual_dari_target_untung_dibulatkan_ke_atas_500(): void
    {
        $this->makeMenu('MENU UNTUNG', '18000', [[$this->gula, '15']]);

        // Modal 300, target 50% -> 600 -> dibulatkan ke atas 1.000
        $this->actingAs($this->owner)
            ->get(route('home', ['target' => '50']))
            ->assertOk()
            ->assertSee('Saran harga jual')
            ->assertSee('Rp&nbsp;1.000', false);

        // Target tidak valid diabaikan
        $this->actingAs($this->owner)
            ->get(route('home', ['target' => '150']))
            ->assertOk()
            ->assertDontSee('Saran harga jual');
    }

    public function test_rincian_biaya_per_bahan_tampil(): void
    {
        $this->makeMenu('MENU UNTUNG', '18000', [[$this->gula, '15']]);

        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Lihat biaya per bahan')
            ->assertSee('GULA PASIR');
    }

    /**
     * @param  array<int, array{0: MasterIngredientModels, 1: string}>  $items
     */
    private function makeMenu(string $name, string $price, array $items): MasterMenuModels
    {
        $menu = MasterMenuModels::create([
            'master_menu_code' => $this->testCode('MN'),
            'menu_code' => str_replace(' ', '-', $name),
            'name' => $name,
            'selling_price' => $price,
        ]);

        foreach ($items as [$ingredient, $quantity]) {
            MasterRecipeItemModels::create([
                'master_recipe_item_code' => $this->testCode('RS'),
                'master_menu_code' => $menu->master_menu_code,
                'master_ingredient_code' => $ingredient->master_ingredient_code,
                'quantity' => $quantity,
            ]);
        }

        return $menu;
    }

    private function makePurchase(MasterIngredientModels $ingredient, string $quantity, string $totalPrice): void
    {
        TrxPurchaseModels::create([
            'trx_purchase_code' => $this->testCode('PB'),
            'master_ingredient_code' => $ingredient->master_ingredient_code,
            'purchased_at' => Carbon::now('Asia/Jakarta')->toDateString(),
            'quantity' => $quantity,
            'total_price' => $totalPrice,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeIngredient(string $code, string $name): MasterIngredientModels
    {
        return MasterIngredientModels::create([
            'master_ingredient_code' => $this->testCode('BH'),
            'ingredient_code' => $code,
            'name' => $name,
            'unit' => 'gram',
            'type' => 'raw',
            'is_active' => true,
        ]);
    }
}

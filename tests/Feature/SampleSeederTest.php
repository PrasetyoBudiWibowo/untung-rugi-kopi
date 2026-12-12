<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\UserModels;
use App\Services\MenuCostCalculatorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_contoh_sesuai_contoh_soal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $calculator = app(MenuCostCalculatorService::class);

        $kopiSusu = $calculator->calculateMenu(
            MasterMenuModels::query()->where('menu_code', 'KOPI-SUSU')->firstOrFail()
        );

        $this->assertTrue($kopiSusu['is_complete']);
        $this->assertSame('7559.4737', $kopiSusu['total_cost']);
        $this->assertSame('58.00', $kopiSusu['profit_percent']);

        $latte = $calculator->calculateMenu(
            MasterMenuModels::query()->where('menu_code', 'LATTE')->firstOrFail()
        );

        $this->assertTrue($latte['is_loss']);

        $esKopiAren = $calculator->calculateMenu(
            MasterMenuModels::query()->where('menu_code', 'ES-KOPI-AREN')->firstOrFail()
        );

        $this->assertFalse($esKopiAren['is_complete']);
    }

    public function test_menjalankan_seeder_dua_kali_tidak_menggandakan_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, MasterIngredientModels::count());
        $this->assertSame(4, MasterMenuModels::count());
        $this->assertSame(1, UserModels::count());
    }

    public function test_beranda_menampilkan_data_contoh_dengan_urutan_yang_benar(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = UserModels::query()->where('email', 'pemilik@untungrugikopi.test')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['LATTE', 'ES KOPI GULA AREN', 'KOPI HITAM', 'KOPI SUSU']);
    }
}

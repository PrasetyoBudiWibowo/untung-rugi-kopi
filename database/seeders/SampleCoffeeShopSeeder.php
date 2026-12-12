<?php

namespace Database\Seeders;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\UserModels;
use App\Services\IngredientService;
use App\Services\MenuService;
use App\Services\ProcessingService;
use App\Services\PurchaseService;
use App\Services\RecipeService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class SampleCoffeeShopSeeder extends Seeder
{
    public function run(): void
    {
        if (MasterIngredientModels::query()->exists() || MasterMenuModels::query()->exists()) {
            $this->command?->info('Data contoh dilewati: bahan atau menu sudah ada.');

            return;
        }

        $owner = UserModels::query()->where('email', 'pemilik@untungrugikopi.test')->first();

        if (!$owner) {
            throw new RuntimeException('Akun pemilik belum ada. Jalankan OwnerUserSeeder lebih dulu.');
        }

        // Semua data dibuat atas nama pemilik, lewat service yang sama dengan layar aplikasi.
        Auth::setUser($owner);

        $today = Carbon::now('Asia/Jakarta');
        $daysAgo = fn(int $days): string => $today->copy()->subDays($days)->toDateString();

        // Bahan mentah
        $bijiKopi = $this->createIngredient('BJ-KOPI', 'BIJI KOPI', 'gram');
        $susu = $this->createIngredient('SUSU', 'SUSU', 'ml');
        $gula = $this->createIngredient('GULA', 'GULA', 'gram');
        $gelas = $this->createIngredient('GELAS', 'GELAS PLASTIK', 'pcs');
        $gulaAren = $this->createIngredient('GULA-AREN', 'GULA AREN', 'gram');

        // Bahan olahan: bubuk kopi dibuat dari biji kopi
        $bubukKopi = $this->createIngredient('BK-GILING', 'BUBUK KOPI', 'gram', 'processed', $bijiKopi);

        // Pembelian. Biji kopi punya dua pembelian: yang terbaru (Rp200.000) dipakai untuk modal.
        // Gula aren sengaja belum pernah dibeli, supaya terlihat menu dengan data belum lengkap.
        $this->createPurchase($bijiKopi, $daysAgo(14), '1000', '190000');
        $this->createPurchase($bijiKopi, $daysAgo(10), '1000', '200000');
        $this->createPurchase($susu, $daysAgo(10), '1000', '20000');
        $this->createPurchase($gula, $daysAgo(10), '1000', '18000');
        $this->createPurchase($gelas, $daysAgo(10), '50', '25000');

        // Pengolahan: 1.000 gram biji kopi menjadi 950 gram bubuk
        $this->createProcessing($bubukKopi, $daysAgo(9), '1000', '950');

        // Menu dan resep
        $kopiSusu = $this->createMenu('KOPI-SUSU', 'KOPI SUSU', '18000');
        $this->addRecipeItem($kopiSusu, $bubukKopi, '18');
        $this->addRecipeItem($kopiSusu, $susu, '150');
        $this->addRecipeItem($kopiSusu, $gula, '15');
        $this->addRecipeItem($kopiSusu, $gelas, '1');

        $kopiHitam = $this->createMenu('KOPI-HITAM', 'KOPI HITAM', '8000');
        $this->addRecipeItem($kopiHitam, $bubukKopi, '18');
        $this->addRecipeItem($kopiHitam, $gula, '10');
        $this->addRecipeItem($kopiHitam, $gelas, '1');

        $latte = $this->createMenu('LATTE', 'LATTE', '9000');
        $this->addRecipeItem($latte, $bubukKopi, '18');
        $this->addRecipeItem($latte, $susu, '250');
        $this->addRecipeItem($latte, $gula, '15');
        $this->addRecipeItem($latte, $gelas, '1');

        $esKopiAren = $this->createMenu('ES-KOPI-AREN', 'ES KOPI GULA AREN', '15000');
        $this->addRecipeItem($esKopiAren, $bubukKopi, '18');
        $this->addRecipeItem($esKopiAren, $susu, '100');
        $this->addRecipeItem($esKopiAren, $gulaAren, '20');
        $this->addRecipeItem($esKopiAren, $gelas, '1');

        $this->command?->info('Data contoh kedai kopi berhasil dibuat.');
    }


    private function createIngredient(
        string $code,
        string $name,
        string $unit,
        string $type = MasterIngredientModels::TYPE_RAW,
        ?string $sourceCode = null
    ): string {
        $result = app(IngredientService::class)->createIngredient([
            'ingredient_code'               => $code,
            'name'                          => $name,
            'unit'                          => $unit,
            'type'                          => $type,
            'source_master_ingredient_code' => $sourceCode,
        ], Str::random(40));

        return $this->dataOf($result, "bahan {$name}")['master_ingredient_code'];
    }

    private function createPurchase(string $ingredientCode, string $date, string $quantity, string $totalPrice): void
    {
        $result = app(PurchaseService::class)->createPurchase([
            'master_ingredient_code' => $ingredientCode,
            'purchased_at'           => $date,
            'quantity'               => $quantity,
            'total_price'            => $totalPrice,
        ], Str::random(40));

        $this->dataOf($result, 'pembelian ' . $ingredientCode);
    }

    private function createProcessing(string $ingredientCode, string $date, string $inputQuantity, string $outputQuantity): void
    {
        $result = app(ProcessingService::class)->createProcessing([
            'master_ingredient_code' => $ingredientCode,
            'processed_at'           => $date,
            'input_quantity'         => $inputQuantity,
            'output_quantity'        => $outputQuantity,
        ], Str::random(40));

        $this->dataOf($result, 'pengolahan ' . $ingredientCode);
    }

    private function createMenu(string $code, string $name, string $sellingPrice): string
    {
        $result = app(MenuService::class)->createMenu([
            'menu_code'     => $code,
            'name'          => $name,
            'selling_price' => $sellingPrice,
        ], Str::random(40));

        return $this->dataOf($result, "menu {$name}")['master_menu_code'];
    }

    private function addRecipeItem(string $menuCode, string $ingredientCode, string $quantity): void
    {
        $result = app(RecipeService::class)->createRecipeItem($menuCode, [
            'master_ingredient_code' => $ingredientCode,
            'quantity'               => $quantity,
        ], Str::random(40));

        $this->dataOf($result, 'resep ' . $menuCode);
    }

    private function dataOf(array $result, string $label): array
    {
        if (!($result['status'] ?? false) || !isset($result['data'])) {
            throw new RuntimeException("Gagal membuat data contoh ({$label}): " . ($result['message'] ?? 'tidak diketahui'));
        }

        return $result['data'];
    }
}

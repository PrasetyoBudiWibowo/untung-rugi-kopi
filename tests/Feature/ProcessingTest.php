<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\TrxProcessingBatchModels;
use App\Models\TrxPurchaseModels;
use App\Models\UserModels;
use App\Services\MenuCostCalculatorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProcessingTest extends TestCase
{
    use RefreshDatabase;

    private UserModels $owner;

    private MasterIngredientModels $bijiKopi;

    private MasterIngredientModels $bubukKopi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);

        $this->bijiKopi = $this->makeIngredient('BJ-KOPI', 'Biji Kopi', 'gram');
        $this->bubukKopi = $this->makeIngredient('BK-GILING', 'Bubuk Kopi', 'gram', 'processed', true, $this->bijiKopi);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('processings.index'))->assertRedirect(route('login'));
    }

    public function test_mencatat_pengolahan_tersimpan_dengan_pelaku_dan_riwayat(): void
    {
        $processing = $this->createProcessing();

        $this->assertDatabaseHas('trx_processing_batch', [
            'trx_processing_batch_code' => $processing->trx_processing_batch_code,
            'master_ingredient_code' => $this->bubukKopi->master_ingredient_code,
            'status' => 'active',
            'created_by_user_id' => $this->owner->id,
        ]);

        $this->assertStringStartsWith('PG-' . Carbon::now('Asia/Jakarta')->format('Ymd') . '-', $processing->trx_processing_batch_code);

        $this->assertDatabaseHas('riwayat_trx_processing_batch', [
            'trx_processing_batch_code' => $processing->trx_processing_batch_code,
            'action' => 'created',
            'user_name' => 'Pemilik Tes',
            'ingredient_name' => 'Bubuk Kopi',
        ]);
    }

    public function test_kirim_ganda_dengan_token_sama_hanya_menyimpan_satu_pengolahan(): void
    {
        $payload = $this->payload();

        $this->actingAs($this->owner)->postJson(route('processings.store'), $payload)->assertOk();

        $this->actingAs($this->owner)
            ->postJson(route('processings.store'), $payload)
            ->assertOk()
            ->assertJson(['status' => true, 'redirect' => route('processings.index')]);

        $this->assertSame(1, TrxProcessingBatchModels::count());
        $this->assertSame(1, DB::table('riwayat_trx_processing_batch')->count());
    }

    public function test_bahan_mentah_atau_nonaktif_tidak_bisa_diolah(): void
    {
        $nonaktif = $this->makeIngredient('BK-LAMA', 'Bubuk Lama', 'gram', 'processed', false, $this->bijiKopi);

        foreach ([$this->bijiKopi, $nonaktif] as $ingredient) {
            $this->actingAs($this->owner)
                ->postJson(route('processings.store'), $this->payload(['master_ingredient_code' => $ingredient->master_ingredient_code]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('master_ingredient_code');
        }

        $this->assertSame(0, TrxProcessingBatchModels::count());
    }

    public function test_bahan_sumber_nonaktif_ditolak(): void
    {
        $this->bijiKopi->update(['is_active' => false]);

        $this->actingAs($this->owner)
            ->postJson(route('processings.store'), $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('master_ingredient_code');

        $this->assertSame(0, TrxProcessingBatchModels::count());
    }

    public function test_jumlah_memakai_koma_desimal_dan_menolak_titik_dan_nol(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('processings.store'), $this->payload(['output_quantity' => '950,5']))
            ->assertOk();

        $this->assertSame('950.500', TrxProcessingBatchModels::firstOrFail()->output_quantity);

        foreach (['1.5', '1.000', 'abc', '0', '0,000'] as $invalid) {
            $this->actingAs($this->owner)
                ->postJson(route('processings.store'), $this->payload(['input_quantity' => $invalid]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('input_quantity');
        }

        $this->assertSame(1, TrxProcessingBatchModels::count());
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('processings.store'), $this->payload([
                'processed_at' => Carbon::now('Asia/Jakarta')->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('processed_at');
    }

    public function test_modal_bahan_olahan_dihitung_dari_harga_bahan_sumber_dan_hasil_jadi(): void
    {
        $this->makePurchase($this->bijiKopi, '1000', '200000');
        $this->createProcessing(['input_quantity' => '1000', 'output_quantity' => '950']);

        $cost = app(MenuCostCalculatorService::class)->unitCostOf($this->bubukKopi);

        // Rp200.000 / 950 gram = Rp210,5263 per gram
        $this->assertNull($cost['reason']);
        $this->assertStringStartsWith('210.5263', $cost['cost']);
    }

    public function test_mengubah_hasil_jadi_mengubah_modal_dan_mencatat_riwayat(): void
    {
        $this->makePurchase($this->bijiKopi, '1000', '200000');
        $processing = $this->createProcessing(['input_quantity' => '1000', 'output_quantity' => '950']);

        $this->actingAs($this->owner)
            ->putJson(route('processings.update', $processing), [
                'processed_at' => $processing->processed_at->format('Y-m-d'),
                'input_quantity' => '1000',
                'output_quantity' => '900',
            ])
            ->assertOk();

        $cost = app(MenuCostCalculatorService::class)->unitCostOf($this->bubukKopi);
        $this->assertStringStartsWith('222.2222', $cost['cost']);

        $this->assertDatabaseHas('riwayat_trx_processing_batch', [
            'trx_processing_batch_code' => $processing->trx_processing_batch_code,
            'action' => 'updated',
        ]);
    }

    public function test_ubah_tanpa_perubahan_tidak_menambah_riwayat(): void
    {
        $processing = $this->createProcessing();

        $this->actingAs($this->owner)
            ->putJson(route('processings.update', $processing), [
                'processed_at' => $processing->processed_at->format('Y-m-d'),
                'input_quantity' => '1000',
                'output_quantity' => '950',
            ])
            ->assertOk()
            ->assertJson(['message' => 'Tidak ada perubahan.']);

        $this->assertSame(1, DB::table('riwayat_trx_processing_batch')->count());
    }

    public function test_membatalkan_pengolahan_menghapus_pengaruhnya_ke_modal_tanpa_menghapus_data(): void
    {
        $this->makePurchase($this->bijiKopi, '1000', '200000');
        $processing = $this->createProcessing();

        $this->actingAs($this->owner)
            ->postJson(route('processings.cancel', $processing), ['cancel_reason' => 'Salah input'])
            ->assertOk();

        $this->assertDatabaseHas('trx_processing_batch', [
            'trx_processing_batch_code' => $processing->trx_processing_batch_code,
            'status' => 'cancelled',
            'cancel_reason' => 'Salah input',
            'cancelled_by_user_id' => $this->owner->id,
        ]);

        $cost = app(MenuCostCalculatorService::class)->unitCostOf($this->bubukKopi);
        $this->assertNull($cost['cost']);

        $this->actingAs($this->owner)
            ->putJson(route('processings.update', $processing), [
                'processed_at' => $processing->processed_at->format('Y-m-d'),
                'input_quantity' => '1000',
                'output_quantity' => '900',
            ])
            ->assertStatus(422);
    }

    public function test_pembatalan_wajib_beralasan(): void
    {
        $processing = $this->createProcessing();

        $this->actingAs($this->owner)
            ->postJson(route('processings.cancel', $processing), ['cancel_reason' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cancel_reason');
    }

    public function test_halaman_daftar_detail_catat_dan_ubah_tampil(): void
    {
        $this->makePurchase($this->bijiKopi, '1000', '200000');
        $processing = $this->createProcessing();

        $this->actingAs($this->owner)->get(route('processings.index'))
            ->assertOk()->assertSee($processing->trx_processing_batch_code);

        $this->actingAs($this->owner)->get(route('processings.show', $processing))
            ->assertOk()->assertSee('Pengaruh ke modal');

        $this->actingAs($this->owner)->get(route('processings.create'))
            ->assertOk()->assertSee('Bubuk Kopi');

        $this->actingAs($this->owner)->get(route('processings.edit', $processing))
            ->assertOk()->assertSee('Simpan Perubahan');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'form_token' => Str::random(40),
            'master_ingredient_code' => $this->bubukKopi->master_ingredient_code,
            'processed_at' => Carbon::now('Asia/Jakarta')->toDateString(),
            'input_quantity' => '1000',
            'output_quantity' => '950',
        ], $override);
    }

    private function createProcessing(array $override = []): TrxProcessingBatchModels
    {
        $this->actingAs($this->owner)
            ->postJson(route('processings.store'), $this->payload($override))
            ->assertOk()
            ->assertJson(['status' => true]);

        return TrxProcessingBatchModels::query()->latestFirst()->firstOrFail();
    }

    private function makePurchase(MasterIngredientModels $ingredient, string $quantity, string $totalPrice): TrxPurchaseModels
    {
        return TrxPurchaseModels::create([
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

    private function makeIngredient(
        string $code,
        string $name,
        string $unit,
        string $type = 'raw',
        bool $active = true,
        ?MasterIngredientModels $source = null
    ): MasterIngredientModels {
        return MasterIngredientModels::create([
            'master_ingredient_code' => $this->testCode('BH'),
            'ingredient_code' => $code,
            'name' => $name,
            'unit' => $unit,
            'type' => $type,
            'source_master_ingredient_code' => $source?->master_ingredient_code,
            'is_active' => $active,
        ]);
    }
}

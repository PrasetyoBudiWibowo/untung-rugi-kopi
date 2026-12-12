<?php

namespace Tests\Feature;

use App\Models\MasterIngredientModels;
use App\Models\TrxPurchaseModels;
use App\Models\UserModels;
use App\Services\MenuCostCalculatorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private UserModels $owner;

    private MasterIngredientModels $bijiKopi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);

        $this->bijiKopi = $this->makeIngredient('BJ-KOPI', 'Biji Kopi', 'gram');
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('purchases.index'))->assertRedirect(route('login'));
    }

    public function test_daftar_menampilkan_yang_aktif_saja_kecuali_filter_semua(): void
    {
        $aktif = $this->createPurchase();
        $batal = $this->createPurchase(['quantity' => '500', 'total_price' => '90000']);

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $batal), ['cancel_reason' => 'Salah input']);

        $this->actingAs($this->owner)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee($aktif->trx_purchase_code)
            ->assertDontSee($batal->trx_purchase_code);

        $this->actingAs($this->owner)
            ->get(route('purchases.index', ['status' => 'all']))
            ->assertSee($aktif->trx_purchase_code)
            ->assertSee($batal->trx_purchase_code);

        $this->actingAs($this->owner)
            ->get(route('purchases.index', ['status' => 'cancelled']))
            ->assertDontSee($aktif->trx_purchase_code)
            ->assertSee($batal->trx_purchase_code);
    }

    public function test_mencatat_pembelian_tersimpan_dengan_pelaku_dan_riwayat(): void
    {
        $purchase = $this->createPurchase();

        $this->assertDatabaseHas('trx_purchase', [
            'trx_purchase_code' => $purchase->trx_purchase_code,
            'master_ingredient_code' => $this->bijiKopi->master_ingredient_code,
            'status' => 'active',
            'created_by_user_id' => $this->owner->id,
            'updated_by_user_id' => $this->owner->id,
        ]);

        $this->assertStringStartsWith('PB-' . Carbon::now('Asia/Jakarta')->format('Ymd') . '-', $purchase->trx_purchase_code);

        $this->assertDatabaseHas('riwayat_trx_purchase', [
            'trx_purchase_code' => $purchase->trx_purchase_code,
            'action' => 'created',
            'user_id' => $this->owner->id,
            'user_name' => 'Pemilik Tes',
            'ingredient_name' => 'Biji Kopi',
        ]);
    }

    public function test_kirim_ganda_dengan_token_sama_hanya_menyimpan_satu_pembelian(): void
    {
        $payload = $this->payload();

        $this->actingAs($this->owner)->postJson(route('purchases.store'), $payload)->assertOk();

        $this->actingAs($this->owner)
            ->postJson(route('purchases.store'), $payload)
            ->assertOk()
            ->assertJson([
                'status' => true,
                'redirect' => route('purchases.index'),
            ]);

        $this->assertSame(1, TrxPurchaseModels::count());
        $this->assertSame(1, DB::table('riwayat_trx_purchase')->count());
    }

    public function test_jumlah_memakai_koma_desimal_dan_menolak_titik(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('purchases.store'), $this->payload(['quantity' => '1,5']))
            ->assertOk();

        $this->assertSame('1.500', TrxPurchaseModels::firstOrFail()->quantity);

        foreach (['1.5', '1.000', 'abc', '0', '0,000'] as $invalid) {
            $this->actingAs($this->owner)
                ->postJson(route('purchases.store'), $this->payload(['quantity' => $invalid]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('quantity');
        }

        $this->assertSame(1, TrxPurchaseModels::count());
    }

    public function test_total_harga_hanya_angka_bulat_dan_lebih_dari_nol(): void
    {
        foreach (['200,50', '200.000', '0', '-5', 'dua ratus'] as $invalid) {
            $this->actingAs($this->owner)
                ->postJson(route('purchases.store'), $this->payload(['total_price' => $invalid]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('total_price');
        }

        $this->assertSame(0, TrxPurchaseModels::count());
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('purchases.store'), $this->payload([
                'purchased_at' => Carbon::now('Asia/Jakarta')->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('purchased_at');
    }

    public function test_bahan_nonaktif_atau_olahan_tidak_bisa_dibeli(): void
    {
        $nonaktif = $this->makeIngredient('GULA', 'Gula', 'gram', 'raw', false);
        $olahan = $this->makeIngredient('BK-GILING', 'Bubuk Kopi', 'gram', 'processed', true, $this->bijiKopi);

        foreach ([$nonaktif, $olahan] as $ingredient) {
            $this->actingAs($this->owner)
                ->postJson(route('purchases.store'), $this->payload([
                    'master_ingredient_code' => $ingredient->master_ingredient_code,
                ]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('master_ingredient_code');
        }

        $this->assertSame(0, TrxPurchaseModels::count());
    }

    public function test_pembelian_baru_mengubah_harga_satuan_dan_pembatalan_mengembalikannya(): void
    {
        $calculator = app(MenuCostCalculatorService::class);
        $weekAgo = Carbon::now('Asia/Jakarta')->subDays(7)->toDateString();

        $this->createPurchase(['purchased_at' => $weekAgo, 'quantity' => '1000', 'total_price' => '200000']);
        $this->assertEquals(200.0, (float) $calculator->unitCostOf($this->bijiKopi->fresh())['cost']);

        $baru = $this->createPurchase(['quantity' => '1000', 'total_price' => '220000']);
        $this->assertEquals(220.0, (float) $calculator->unitCostOf($this->bijiKopi->fresh())['cost']);

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $baru), ['cancel_reason' => 'Harga salah catat'])
            ->assertOk();

        $this->assertEquals(200.0, (float) $calculator->unitCostOf($this->bijiKopi->fresh())['cost']);
    }

    public function test_mengubah_pembelian_mencatat_riwayat_dan_pembelian_batal_tidak_bisa_diubah(): void
    {
        $purchase = $this->createPurchase();

        $this->actingAs($this->owner)
            ->putJson(route('purchases.update', $purchase), [
                'purchased_at' => $purchase->purchased_at->format('Y-m-d'),
                'quantity' => '1,5',
                'total_price' => '250000',
            ])
            ->assertOk()
            ->assertJson(['status' => true, 'redirect' => route('purchases.show', $purchase)]);

        $fresh = $purchase->fresh();
        $this->assertSame('1.500', $fresh->quantity);
        $this->assertSame('250000.00', $fresh->total_price);

        $row = DB::table('riwayat_trx_purchase')->where('action', 'updated')->first();
        $this->assertNotNull($row);
        $changes = json_decode($row->changes, true);
        $this->assertSame('1.500', $changes['quantity']['new']);
        $this->assertSame('250000.00', $changes['total_price']['new']);
        $this->assertArrayNotHasKey('purchased_at', $changes);

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $purchase), ['cancel_reason' => 'Dibatalkan tes']);

        $this->actingAs($this->owner)
            ->putJson(route('purchases.update', $purchase), [
                'purchased_at' => $purchase->purchased_at->format('Y-m-d'),
                'quantity' => '2',
                'total_price' => '300000',
            ])
            ->assertStatus(422)
            ->assertJson(['status' => false]);
    }

    public function test_pembatalan_wajib_alasan_dan_aman_dipencet_dua_kali(): void
    {
        $purchase = $this->createPurchase();

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $purchase), ['cancel_reason' => ' '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cancel_reason');

        $this->assertSame('active', $purchase->fresh()->status);

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $purchase), ['cancel_reason' => 'Salah input jumlah'])
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $purchase), ['cancel_reason' => 'Salah input jumlah'])
            ->assertOk();

        $fresh = $purchase->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertSame('Salah input jumlah', $fresh->cancel_reason);
        $this->assertSame($this->owner->id, $fresh->cancelled_by_user_id);
        $this->assertNotNull($fresh->cancelled_at);

        $this->assertSame(1, DB::table('riwayat_trx_purchase')->where('action', 'cancelled')->count());
    }

    public function test_halaman_detail_dan_halaman_ubah_pembelian_batal(): void
    {
        $purchase = $this->createPurchase();

        $this->actingAs($this->owner)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee('Biji Kopi')
            ->assertSee('Riwayat perubahan')
            ->assertSee('terbaru');

        $this->actingAs($this->owner)->get(route('purchases.edit', $purchase))->assertOk();

        $this->actingAs($this->owner)
            ->postJson(route('purchases.cancel', $purchase), ['cancel_reason' => 'Salah input jumlah']);

        $this->actingAs($this->owner)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee('Salah input jumlah')
            ->assertSee('tidak dihitung');

        $this->actingAs($this->owner)
            ->get(route('purchases.edit', $purchase))
            ->assertRedirect(route('purchases.show', $purchase));
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'form_token' => Str::random(40),
            'master_ingredient_code' => $this->bijiKopi->master_ingredient_code,
            'purchased_at' => Carbon::now('Asia/Jakarta')->toDateString(),
            'quantity' => '1000',
            'total_price' => '200000',
        ], $override);
    }

    private function createPurchase(array $override = []): TrxPurchaseModels
    {
        $this->actingAs($this->owner)
            ->postJson(route('purchases.store'), $this->payload($override))
            ->assertOk()
            ->assertJson(['status' => true]);

        return TrxPurchaseModels::query()->orderByDesc('created_at')->orderByDesc('trx_purchase_code')->firstOrFail();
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

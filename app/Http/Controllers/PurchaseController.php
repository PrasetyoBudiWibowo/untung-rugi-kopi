<?php

namespace App\Http\Controllers;

use App\Models\MasterIngredientModels;
use App\Models\TrxPurchaseModels;
use App\Services\PurchaseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    protected $purchaseService;

    public function __construct(PurchaseService $purchaseService)
    {
        $this->purchaseService = $purchaseService;
    }

    /*
    |--------------------------------------------------------------------------
    | Halaman (Blade)
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        try {
            $result = $this->purchaseService->getAllPurchase($request->query());

            if (!$result['status']) {
                return redirect()->route('home')->with('error', $result['message']);
            }

            return view('purchase.page_list_purchase', $result['data']);
        } catch (\Throwable $th) {
            Log::error('index purchase failed: ' . $th->getMessage());

            return redirect()->route('home')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function create()
    {
        try {
            $result = $this->purchaseService->getCreateFormData();

            if (!$result['status']) {
                return redirect()->route('purchases.index')->with('error', $result['message']);
            }

            return view('purchase.page_create_purchase', $result['data']);
        } catch (\Throwable $th) {
            Log::error('create purchase page failed: ' . $th->getMessage());

            return redirect()->route('purchases.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function show(TrxPurchaseModels $purchase)
    {
        try {
            $result = $this->purchaseService->getPurchaseDetail($purchase);

            if (!$result['status']) {
                return redirect()->route('purchases.index')->with('error', $result['message']);
            }

            return view('purchase.page_detail_purchase', $result['data']);
        } catch (\Throwable $th) {
            Log::error('show purchase failed: ' . $th->getMessage());

            return redirect()->route('purchases.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function edit(TrxPurchaseModels $purchase)
    {
        try {
            $result = $this->purchaseService->getEditFormData($purchase);

            if (!$result['status']) {
                return redirect()->route('purchases.show', $purchase)->with('error', $result['message']);
            }

            return view('purchase.page_edit_purchase', $result['data']);
        } catch (\Throwable $th) {
            Log::error('edit purchase page failed: ' . $th->getMessage());

            return redirect()->route('purchases.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Aksi (JSON)
    |--------------------------------------------------------------------------
    */

    public function createPurchase(Request $request)
    {
        try {
            $this->normalizeInput($request);

            $validated = $request->validate(
                array_merge(
                    [
                        'form_token' => ['required', 'string', 'size:40'],
                        'master_ingredient_code' => [
                            'required',
                            'string',
                            Rule::exists('master_ingredient', 'master_ingredient_code')
                                ->where(fn($query) => $query
                                    ->where('type', MasterIngredientModels::TYPE_RAW)
                                    ->where('is_active', true)),
                        ],
                    ],
                    $this->purchaseRules()
                ),
                $this->purchaseMessages()
            );

            $result = $this->purchaseService->createPurchase($validated, $validated['form_token']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            // data null berarti formulir yang sama sudah pernah tersimpan (klik ganda).
            $redirect = $result['data'] === null
                ? route('purchases.index')
                : route('purchases.show', $result['data']['trx_purchase_code']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => $redirect,
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('createPurchase failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updatePurchase(Request $request, string $code)
    {
        try {
            if (!$this->purchaseService->findPurchase($code)) {
                return response()->json(['status' => false, 'message' => 'Pembelian tidak ditemukan'], 404);
            }

            $this->normalizeInput($request);

            $validated = $request->validate($this->purchaseRules(), $this->purchaseMessages());

            $result = $this->purchaseService->updatePurchase($code, $validated);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('purchases.show', $code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('updatePurchase failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function cancelPurchase(Request $request, string $code)
    {
        try {
            $request->merge(['cancel_reason' => trim((string) $request->input('cancel_reason'))]);

            $validated = $request->validate(
                ['cancel_reason' => ['required', 'string', 'min:3', 'max:255']],
                [
                    'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
                    'cancel_reason.min'      => 'Alasan pembatalan minimal 3 karakter.',
                    'cancel_reason.max'      => 'Alasan pembatalan maksimal 255 karakter.',
                ]
            );

            $result = $this->purchaseService->cancelPurchase($code, $validated['cancel_reason']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('purchases.show', $code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('cancelPurchase failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------------------
    */

    private function failResponse(array $result)
    {
        $body = [
            'status'  => false,
            'message' => $result['message'],
        ];

        if (isset($result['errors'])) {
            $body['errors'] = $result['errors'];
        }

        return response()->json($body, $result['code'] ?? 500);
    }

    private function normalizeInput(Request $request): void
    {
        $request->merge([
            'purchased_at' => trim((string) $request->input('purchased_at')),
            'quantity'     => str_replace(' ', '', trim((string) $request->input('quantity'))),
            'total_price'  => str_replace(' ', '', trim((string) $request->input('total_price'))),
        ]);
    }

    private function purchaseRules(): array
    {
        $mustBePositive = function (string $attribute, mixed $value, \Closure $fail) {
            if ((float) str_replace(',', '.', (string) $value) <= 0) {
                $fail('Nilai harus lebih dari 0.');
            }
        };

        return [
            'purchased_at' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $today = Carbon::now('Asia/Jakarta')->toDateString();

                    if ($value > $today) {
                        $fail('Tanggal pembelian tidak boleh di masa depan.');
                    } elseif ($value < '2000-01-01') {
                        $fail('Tanggal pembelian tidak valid.');
                    }
                },
            ],
            'quantity' => ['bail', 'required', 'string', 'regex:/^\d{1,9}(,\d{1,3})?$/', $mustBePositive],
            'total_price' => ['bail', 'required', 'string', 'regex:/^\d{1,12}$/', $mustBePositive],
        ];
    }

    private function purchaseMessages(): array
    {
        return [
            'form_token.required' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'form_token.size' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'master_ingredient_code.required' => 'Bahan wajib dipilih.',
            'master_ingredient_code.exists' => 'Bahan harus berupa bahan mentah yang aktif.',
            'purchased_at.required' => 'Tanggal pembelian wajib diisi.',
            'purchased_at.date_format' => 'Format tanggal tidak valid.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.regex' => 'Jumlah hanya angka. Pakai koma untuk desimal (contoh: 1,5), tanpa titik.',
            'total_price.required' => 'Total harga wajib diisi.',
            'total_price.regex' => 'Total harga hanya angka bulat rupiah, tanpa titik atau koma (contoh: 200000).',
        ];
    }
}

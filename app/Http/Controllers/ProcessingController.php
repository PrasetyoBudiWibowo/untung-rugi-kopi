<?php

namespace App\Http\Controllers;

use App\Models\MasterIngredientModels;
use App\Models\TrxProcessingBatchModels;
use App\Services\ProcessingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProcessingController extends Controller
{
    protected $processingService;

    public function __construct(ProcessingService $processingService)
    {
        $this->processingService = $processingService;
    }

    /*
    |--------------------------------------------------------------------------
    | Halaman (Blade)
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        try {
            $result = $this->processingService->getAllProcessing($request->query());

            if (!$result['status']) {
                return redirect()->route('home')->with('error', $result['message']);
            }

            return view('processing.page_list_processing', $result['data']);
        } catch (\Throwable $th) {
            Log::error('index processing failed: ' . $th->getMessage());

            return redirect()->route('home')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function create()
    {
        try {
            $result = $this->processingService->getCreateFormData();

            if (!$result['status']) {
                return redirect()->route('processings.index')->with('error', $result['message']);
            }

            return view('processing.page_create_processing', $result['data']);
        } catch (\Throwable $th) {
            Log::error('create processing page failed: ' . $th->getMessage());

            return redirect()->route('processings.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function show(TrxProcessingBatchModels $processing)
    {
        try {
            $result = $this->processingService->getProcessingDetail($processing);

            if (!$result['status']) {
                return redirect()->route('processings.index')->with('error', $result['message']);
            }

            return view('processing.page_detail_processing', $result['data']);
        } catch (\Throwable $th) {
            Log::error('show processing failed: ' . $th->getMessage());

            return redirect()->route('processings.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function edit(TrxProcessingBatchModels $processing)
    {
        try {
            $result = $this->processingService->getEditFormData($processing);

            if (!$result['status']) {
                return redirect()->route('processings.show', $processing)->with('error', $result['message']);
            }

            return view('processing.page_edit_processing', $result['data']);
        } catch (\Throwable $th) {
            Log::error('edit processing page failed: ' . $th->getMessage());

            return redirect()->route('processings.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Aksi (JSON)
    |--------------------------------------------------------------------------
    */

    public function createProcessing(Request $request)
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
                                    ->where('type', MasterIngredientModels::TYPE_PROCESSED)
                                    ->where('is_active', true)),
                        ],
                    ],
                    $this->processingRules()
                ),
                $this->processingMessages()
            );

            $result = $this->processingService->createProcessing($validated, $validated['form_token']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            // data null berarti formulir yang sama sudah pernah tersimpan (klik ganda).
            $redirect = $result['data'] === null
                ? route('processings.index')
                : route('processings.show', $result['data']['trx_processing_batch_code']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => $redirect,
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('createProcessing failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updateProcessing(Request $request, string $code)
    {
        try {
            if (!$this->processingService->findProcessing($code)) {
                return response()->json(['status' => false, 'message' => 'Pengolahan tidak ditemukan'], 404);
            }

            $this->normalizeInput($request);

            $validated = $request->validate($this->processingRules(), $this->processingMessages());

            $result = $this->processingService->updateProcessing($code, $validated);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('processings.show', $code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('updateProcessing failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function cancelProcessing(Request $request, string $code)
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

            $result = $this->processingService->cancelProcessing($code, $validated['cancel_reason']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('processings.show', $code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('cancelProcessing failed: ' . $th->getMessage());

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
            'processed_at'    => trim((string) $request->input('processed_at')),
            'input_quantity'  => str_replace(' ', '', trim((string) $request->input('input_quantity'))),
            'output_quantity' => str_replace(' ', '', trim((string) $request->input('output_quantity'))),
        ]);
    }

    private function processingRules(): array
    {
        $mustBePositive = function (string $attribute, mixed $value, \Closure $fail) {
            if ((float) str_replace(',', '.', (string) $value) <= 0) {
                $fail('Nilai harus lebih dari 0.');
            }
        };

        return [
            'processed_at' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $today = Carbon::now('Asia/Jakarta')->toDateString();

                    if ($value > $today) {
                        $fail('Tanggal pengolahan tidak boleh di masa depan.');
                    } elseif ($value < '2000-01-01') {
                        $fail('Tanggal pengolahan tidak valid.');
                    }
                },
            ],
            'input_quantity'  => ['bail', 'required', 'string', 'regex:/^\d{1,9}(,\d{1,3})?$/', $mustBePositive],
            'output_quantity' => ['bail', 'required', 'string', 'regex:/^\d{1,9}(,\d{1,3})?$/', $mustBePositive],
        ];
    }

    private function processingMessages(): array
    {
        return [
            'form_token.required' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'form_token.size' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'master_ingredient_code.required' => 'Bahan olahan wajib dipilih.',
            'master_ingredient_code.exists' => 'Bahan harus berupa bahan olahan yang aktif.',
            'processed_at.required' => 'Tanggal pengolahan wajib diisi.',
            'processed_at.date_format' => 'Format tanggal tidak valid.',
            'input_quantity.required' => 'Bahan yang diolah wajib diisi.',
            'input_quantity.regex' => 'Jumlah hanya angka. Pakai koma untuk desimal (contoh: 1,5), tanpa titik.',
            'output_quantity.required' => 'Hasil jadi wajib diisi.',
            'output_quantity.regex' => 'Jumlah hanya angka. Pakai koma untuk desimal (contoh: 1,5), tanpa titik.',
        ];
    }
}

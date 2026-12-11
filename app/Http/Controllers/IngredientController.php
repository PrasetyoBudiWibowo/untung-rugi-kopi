<?php

namespace App\Http\Controllers;

use App\Models\MasterIngredientModels;
use App\Services\IngredientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IngredientController extends Controller
{
    protected $ingredientService;

    public function __construct(IngredientService $ingredientService)
    {
        $this->ingredientService = $ingredientService;
    }


    public function index(Request $request)
    {
        try {
            $result = $this->ingredientService->getAllIngredient($request->query());

            if (!$result['status']) {
                return redirect()->route('home')->with('error', $result['message']);
            }

            return view('ingredient.page_list_ingredient', $result['data']);
        } catch (\Throwable $th) {
            Log::error('index ingredient failed: ' . $th->getMessage());

            return redirect()->route('home')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function create()
    {
        try {
            $result = $this->ingredientService->getCreateFormData();

            if (!$result['status']) {
                return redirect()->route('ingredients.index')->with('error', $result['message']);
            }

            return view('ingredient.page_create_ingredient', $result['data']);
        } catch (\Throwable $th) {
            Log::error('create ingredient page failed: ' . $th->getMessage());

            return redirect()->route('ingredients.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function show(MasterIngredientModels $ingredient)
    {
        try {
            $result = $this->ingredientService->getIngredientDetail($ingredient);

            if (!$result['status']) {
                return redirect()->route('ingredients.index')->with('error', $result['message']);
            }

            return view('ingredient.page_detail_ingredient', $result['data']);
        } catch (\Throwable $th) {
            Log::error('show ingredient failed: ' . $th->getMessage());

            return redirect()->route('ingredients.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function edit(MasterIngredientModels $ingredient)
    {
        try {
            $result = $this->ingredientService->getEditFormData($ingredient);

            if (!$result['status']) {
                return redirect()->route('ingredients.index')->with('error', $result['message']);
            }

            return view('ingredient.page_edit_ingredient', $result['data']);
        } catch (\Throwable $th) {
            Log::error('edit ingredient page failed: ' . $th->getMessage());

            return redirect()->route('ingredients.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }


    public function createIngredient(Request $request)
    {
        try {
            $this->normalizeInput($request);

            $validated = $request->validate(
                array_merge(
                    ['form_token' => ['required', 'string', 'size:40']],
                    $this->ingredientRules(null, null)
                ),
                $this->ingredientMessages()
            );

            $result = $this->ingredientService->createIngredient($validated, $validated['form_token']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            $redirect = $result['data'] === null
                ? route('ingredients.index')
                : route('ingredients.show', $result['data']['master_ingredient_code']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => $redirect,
            ]);
        } catch (ValidationException $e) {
            if ($this->ingredientService->isTokenUsed((string) $request->input('form_token'))) {
                session()->flash('success', 'Bahan sudah tersimpan.');

                return response()->json([
                    'status'   => true,
                    'message'  => 'Bahan sudah tersimpan.',
                    'redirect' => route('ingredients.index'),
                ]);
            }

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('createIngredient failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updateIngredient(Request $request, string $code)
    {
        try {
            $ingredient = $this->ingredientService->findIngredient($code);

            if (!$ingredient) {
                return response()->json(['status' => false, 'message' => 'Bahan tidak ditemukan'], 404);
            }

            $this->normalizeInput($request);

            $validated = $request->validate(
                $this->ingredientRules($ingredient->master_ingredient_code, $ingredient->source_master_ingredient_code),
                $this->ingredientMessages()
            );

            $result = $this->ingredientService->updateIngredient($code, $validated);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('ingredients.show', $code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('updateIngredient failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function activateIngredient(string $code)
    {
        try {
            $result = $this->ingredientService->activateIngredient($code);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('ingredients.show', $code),
            ]);
        } catch (\Throwable $th) {
            Log::error('activateIngredient failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function deactivateIngredient(string $code)
    {
        try {
            $result = $this->ingredientService->deactivateIngredient($code);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('ingredients.show', $code),
            ]);
        } catch (\Throwable $th) {
            Log::error('deactivateIngredient failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function deleteIngredient(string $code)
    {
        try {
            $result = $this->ingredientService->deleteIngredient($code);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('ingredients.index'),
            ]);
        } catch (\Throwable $th) {
            Log::error('deleteIngredient failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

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
            'ingredient_code' => Str::upper(trim((string) $request->input('ingredient_code'))),
            'name'            => Str::upper(trim((string) $request->input('name'))),
        ]);
    }

    private function ingredientRules(?string $ignoreCode, ?string $currentSourceCode): array
    {
        $codeUnique = Rule::unique('master_ingredient', 'ingredient_code');

        if ($ignoreCode !== null) {
            $codeUnique->ignore($ignoreCode, 'master_ingredient_code');
        }

        $sourceExists = Rule::exists('master_ingredient', 'master_ingredient_code')
            ->where(function ($query) use ($currentSourceCode) {
                $query->where('type', MasterIngredientModels::TYPE_RAW)
                    ->where(function ($inner) use ($currentSourceCode) {
                        $inner->where('is_active', true);

                        if ($currentSourceCode !== null) {
                            $inner->orWhere('master_ingredient_code', $currentSourceCode);
                        }
                    });
            });

        return [
            'ingredient_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/', $codeUnique],
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreCode) {
                    $exists = MasterIngredientModels::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                        ->when($ignoreCode !== null, fn($query) => $query->where('master_ingredient_code', '!=', $ignoreCode))
                        ->exists();

                    if ($exists) {
                        $fail('Nama bahan ini sudah dipakai.');
                    }
                },
            ],
            'unit' => ['required', Rule::in(MasterIngredientModels::UNITS)],
            'type' => ['required', Rule::in([MasterIngredientModels::TYPE_RAW, MasterIngredientModels::TYPE_PROCESSED])],
            'source_master_ingredient_code' => [
                'nullable',
                'required_if:type,processed',
                'prohibited_if:type,raw',
                $sourceExists,
            ],
        ];
    }

    private function ingredientMessages(): array
    {
        return [
            'form_token.required' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'form_token.size' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'ingredient_code.required' => 'Kode bahan wajib diisi.',
            'ingredient_code.max' => 'Kode bahan maksimal 20 karakter.',
            'ingredient_code.regex' => 'Kode hanya boleh berisi huruf besar, angka, tanda hubung (-), dan garis bawah (_).',
            'ingredient_code.unique' => 'Kode ini sudah dipakai bahan lain.',
            'name.required' => 'Nama bahan wajib diisi.',
            'name.max' => 'Nama bahan maksimal 100 karakter.',
            'unit.required' => 'Satuan wajib dipilih.',
            'unit.in' => 'Satuan harus gram, ml, atau pcs.',
            'type.required' => 'Jenis bahan wajib dipilih.',
            'type.in' => 'Jenis bahan tidak valid.',
            'source_master_ingredient_code.required_if' => 'Bahan olahan harus memilih bahan sumber.',
            'source_master_ingredient_code.prohibited_if' => 'Bahan mentah tidak boleh punya bahan sumber.',
            'source_master_ingredient_code.exists' => 'Bahan sumber harus berupa bahan mentah yang aktif.',
        ];
    }
}
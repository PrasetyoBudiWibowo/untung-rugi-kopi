<?php

namespace App\Http\Controllers;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Services\RecipeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecipeController extends Controller
{
    protected $recipeService;

    public function __construct(RecipeService $recipeService)
    {
        $this->recipeService = $recipeService;
    }

    /*
    |--------------------------------------------------------------------------
    | Halaman (Blade)
    |--------------------------------------------------------------------------
    */

    public function create(MasterMenuModels $menu)
    {
        try {
            $result = $this->recipeService->getCreateFormData($menu);

            if (!$result['status']) {
                return redirect()->route('menus.show', $menu)->with('error', $result['message']);
            }

            return view('recipe.page_create_recipe_item', $result['data']);
        } catch (\Throwable $th) {
            Log::error('create recipe item page failed: ' . $th->getMessage());

            return redirect()->route('menus.show', $menu)->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function edit(MasterRecipeItemModels $recipeItem)
    {
        try {
            $result = $this->recipeService->getEditFormData($recipeItem);

            if (!$result['status']) {
                return redirect()->route('menus.show', $recipeItem->master_menu_code)->with('error', $result['message']);
            }

            return view('recipe.page_edit_recipe_item', $result['data']);
        } catch (\Throwable $th) {
            Log::error('edit recipe item page failed: ' . $th->getMessage());

            return redirect()->route('menus.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Aksi (JSON)
    |--------------------------------------------------------------------------
    */

    public function createRecipeItem(Request $request, string $menuCode)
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
                                ->where(fn($query) => $query->where('is_active', true)),
                        ],
                    ],
                    $this->recipeRules()
                ),
                $this->recipeMessages()
            );

            $result = $this->recipeService->createRecipeItem($menuCode, $validated, $validated['form_token']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('menus.show', $menuCode),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('createRecipeItem failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updateRecipeItem(Request $request, string $code)
    {
        try {
            $recipeItem = $this->recipeService->findRecipeItem($code);

            if (!$recipeItem) {
                return response()->json(['status' => false, 'message' => 'Bahan resep tidak ditemukan'], 404);
            }

            $this->normalizeInput($request);

            $validated = $request->validate($this->recipeRules(), $this->recipeMessages());

            $result = $this->recipeService->updateRecipeItem($code, $validated);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('menus.show', $recipeItem->master_menu_code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('updateRecipeItem failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function activateRecipeItem(string $code)
    {
        return $this->toggleRecipeItem($code, true);
    }

    public function deactivateRecipeItem(string $code)
    {
        return $this->toggleRecipeItem($code, false);
    }

    /*
    |--------------------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------------------
    */

    private function toggleRecipeItem(string $code, bool $active)
    {
        try {
            $recipeItem = $this->recipeService->findRecipeItem($code);

            if (!$recipeItem) {
                return response()->json(['status' => false, 'message' => 'Bahan resep tidak ditemukan'], 404);
            }

            $result = $active
                ? $this->recipeService->activateRecipeItem($code)
                : $this->recipeService->deactivateRecipeItem($code);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('menus.show', $recipeItem->master_menu_code),
            ]);
        } catch (\Throwable $th) {
            Log::error(($active ? 'activateRecipeItem' : 'deactivateRecipeItem') . ' failed: ' . $th->getMessage());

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
            'quantity' => str_replace(' ', '', trim((string) $request->input('quantity'))),
        ]);
    }

    private function recipeRules(): array
    {
        return [
            'quantity' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{1,9}(,\d{1,3})?$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ((float) str_replace(',', '.', (string) $value) <= 0) {
                        $fail('Jumlah harus lebih dari 0.');
                    }
                },
            ],
        ];
    }

    private function recipeMessages(): array
    {
        return [
            'form_token.required' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'form_token.size' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'master_ingredient_code.required' => 'Bahan wajib dipilih.',
            'master_ingredient_code.exists' => 'Bahan harus aktif.',
            'quantity.required' => 'Jumlah per gelas wajib diisi.',
            'quantity.regex' => 'Jumlah hanya angka. Pakai koma untuk desimal (contoh: 1,5), tanpa titik.',
        ];
    }
}

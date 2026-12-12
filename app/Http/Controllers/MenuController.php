<?php

namespace App\Http\Controllers;

use App\Models\MasterMenuModels;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    protected $menuService;

    public function __construct(MenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    public function index(Request $request)
    {
        try {
            $result = $this->menuService->getAllMenu($request->query());

            if (!$result['status']) {
                return redirect()->route('home')->with('error', $result['message']);
            }

            return view('menu.page_list_menu', $result['data']);
        } catch (\Throwable $th) {
            Log::error('index menu failed: ' . $th->getMessage());

            return redirect()->route('home')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function create()
    {
        return view('menu.page_create_menu');
    }

    public function show(MasterMenuModels $menu)
    {
        try {
            $result = $this->menuService->getMenuDetail($menu);

            if (!$result['status']) {
                return redirect()->route('menus.index')->with('error', $result['message']);
            }

            return view('menu.page_detail_menu', $result['data']);
        } catch (\Throwable $th) {
            Log::error('show menu failed: ' . $th->getMessage());

            return redirect()->route('menus.index')->with('error', 'Terjadi kesalahan pada server');
        }
    }

    public function edit(MasterMenuModels $menu)
    {
        return view('menu.page_edit_menu', ['menu' => $menu]);
    }

    public function createMenu(Request $request)
    {
        try {
            $this->normalizeInput($request);

            $validated = $request->validate(
                array_merge(
                    ['form_token' => ['required', 'string', 'size:40']],
                    $this->menuRules(null)
                ),
                $this->menuMessages()
            );

            $result = $this->menuService->createMenu($validated, $validated['form_token']);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            // data null berarti formulir yang sama sudah pernah tersimpan (klik ganda).
            $redirect = $result['data'] === null
                ? route('menus.index')
                : route('menus.show', $result['data']['master_menu_code']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => $redirect,
            ]);
        } catch (ValidationException $e) {
            // Klik ganda: simpan pertama sudah masuk, sehingga kode menu yang sama kini dianggap bentrok.
            if ($this->menuService->isTokenUsed((string) $request->input('form_token'))) {
                session()->flash('success', 'Menu sudah tersimpan.');

                return response()->json([
                    'status'   => true,
                    'message'  => 'Menu sudah tersimpan.',
                    'redirect' => route('menus.index'),
                ]);
            }

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('createMenu failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updateMenu(Request $request, string $code)
    {
        try {
            if (!$this->menuService->findMenu($code)) {
                return response()->json(['status' => false, 'message' => 'Menu tidak ditemukan'], 404);
            }

            $this->normalizeInput($request);

            $validated = $request->validate($this->menuRules($code), $this->menuMessages());

            $result = $this->menuService->updateMenu($code, $validated);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('menus.show', $code),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            Log::error('updateMenu failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function activateMenu(string $code)
    {
        try {
            $result = $this->menuService->activateMenu($code);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('menus.show', $code),
            ]);
        } catch (\Throwable $th) {
            Log::error('activateMenu failed: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function deactivateMenu(string $code)
    {
        try {
            $result = $this->menuService->deactivateMenu($code);

            if (!$result['status']) {
                return $this->failResponse($result);
            }

            session()->flash('success', $result['message']);

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'redirect' => route('menus.show', $code),
            ]);
        } catch (\Throwable $th) {
            Log::error('deactivateMenu failed: ' . $th->getMessage());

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
            'menu_code'     => Str::upper(trim((string) $request->input('menu_code'))),
            'name'          => Str::upper(trim((string) $request->input('name'))),
            'selling_price' => str_replace(' ', '', trim((string) $request->input('selling_price'))),
        ]);
    }

    private function menuRules(?string $ignoreCode): array
    {
        return [
            'menu_code' => [
                'bail',
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('master_menu', 'menu_code')->ignore($ignoreCode, 'master_menu_code'),
            ],
            'name' => [
                'bail',
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreCode) {
                    $exists = MasterMenuModels::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                        ->when($ignoreCode !== null, fn($query) => $query->where('master_menu_code', '!=', $ignoreCode))
                        ->exists();

                    if ($exists) {
                        $fail('Nama menu sudah dipakai.');
                    }
                },
            ],
            'selling_price' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{1,12}$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ((float) $value <= 0) {
                        $fail('Harga jual harus lebih dari 0.');
                    }
                },
            ],
        ];
    }

    private function menuMessages(): array
    {
        return [
            'form_token.required' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'form_token.size' => 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'menu_code.required' => 'Kode menu wajib diisi.',
            'menu_code.max' => 'Kode menu maksimal 20 karakter.',
            'menu_code.regex' => 'Kode menu hanya boleh huruf besar, angka, tanda hubung (-), dan garis bawah (_).',
            'menu_code.unique' => 'Kode menu sudah dipakai.',
            'name.required' => 'Nama menu wajib diisi.',
            'name.max' => 'Nama menu maksimal 100 karakter.',
            'selling_price.required' => 'Harga jual wajib diisi.',
            'selling_price.regex' => 'Harga jual hanya angka bulat rupiah, tanpa titik atau koma (contoh: 18000).',
        ];
    }
}

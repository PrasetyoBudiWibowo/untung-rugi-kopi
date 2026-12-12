<?php

namespace App\Http\Controllers;

use App\Services\SummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SummaryController extends Controller
{
    protected $summaryService;

    public function __construct(SummaryService $summaryService)
    {
        $this->summaryService = $summaryService;
    }

    public function index(Request $request)
    {
        try {
            $result = $this->summaryService->getSummary($request->query());

            if (!$result['status']) {
                return $this->emptyPage($result['message']);
            }

            return view('home.page_home', $result['data']);
        } catch (\Throwable $th) {
            Log::error('index summary failed: ' . $th->getMessage());

            return $this->emptyPage('Terjadi kesalahan pada server');
        }
    }

    private function emptyPage(string $message)
    {
        session()->now('error', $message);

        return view('home.page_home', [
            'rows'    => collect(),
            'counts'  => ['all' => 0, 'loss' => 0, 'incomplete' => 0, 'profit' => 0],
            'filters' => ['status' => 'all', 'target' => ''],
            'target'  => null,
        ]);
    }
}

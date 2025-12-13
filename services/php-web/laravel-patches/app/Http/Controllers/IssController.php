<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class IssController extends Controller
{
    private function base(): string { 
        return getenv('RUST_BASE') ?: 'http://rust_iss:3000'; 
    }

    private function getJson(string $url, array $qs = []): array {
        if ($qs) $url .= (str_contains($url,'?')?'&':'?') . http_build_query($qs);
        $raw = @file_get_contents($url);
        return $raw ? (json_decode($raw, true) ?: []) : [];
    }

    public function index()
    {
        $base = $this->base();

        $lastData = $this->getJson($base.'/last');
        $last = $lastData['Res'] ?? $lastData;
        
        $trendData = $this->getJson($base.'/iss/trend');
        $trend = $trendData;

        $perPage = request('per_page', 50);
        $history = DB::table('iss_fetch_log')
            ->orderBy('fetched_at', 'desc')
            ->paginate($perPage);

        return view('iss', [
            'last' => $last, 
            'trend' => $trend, 
            'base' => $base,
            'history' => $history
        ]);
    }
}
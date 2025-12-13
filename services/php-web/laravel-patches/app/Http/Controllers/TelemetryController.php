<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TelemetryController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('telemetry_legacy')->orderBy('timestamp', 'desc');
        
        $items = $query->paginate(50);
        
        return view('telemetry.index', [
            'items' => $items,
            'total' => $items->total(),
        ]);
    }
}
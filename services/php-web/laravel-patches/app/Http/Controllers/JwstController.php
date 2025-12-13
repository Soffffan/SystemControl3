<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\JwstHelper;

class JwstController extends Controller
{
    public function index()
    {
        return view('jwst.index');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Gel;
use Illuminate\Http\JsonResponse;

class GelController extends Controller
{
    /**
     * Catalogue des gels, par marque puis nom.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Gel::orderBy('brand')->orderBy('name')->get(),
        ]);
    }
}

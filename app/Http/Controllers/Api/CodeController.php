<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Code;
use Illuminate\Http\JsonResponse;

class CodeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $codes = Code::orderBy('code', 'asc')->pluck('code');

        return response()->json([
            'codes' => $codes->values()->all(),
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

<?php

namespace App\Http\Controllers\Gateway;

use App\Http\Controllers\Controller;
use App\Services\Gateway\SeatPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SeatVaController extends Controller
{
    public function store(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), ['channel' => 'required|string']);
        if ($validator->fails()) {
            return response()->json(['error' => 'channel wajib diisi'], 422);
        }

        $result = app(SeatPaymentService::class)->createVa($id, $request->input('channel'));

        return response()->json([
            'invoice_id' => $result->invoice_id,
            'va_number' => $result->invoice_id,
            'total_amount' => (int) $result->amount,
            'expires_at' => $result->expires_at,
        ]);
    }
}

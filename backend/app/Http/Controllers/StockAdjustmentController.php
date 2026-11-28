<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockAdjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    public function index(): JsonResponse
    {
        $adjustments = StockAdjustment::with('item:id,name,sku,quantity')
            ->latest()
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $adjustments,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_id'        => ['required', 'integer', 'exists:items,id'],
            'reference_code' => ['required', 'string', 'max:50', 'unique:stock_adjustments,reference_code'],
            'type'           => ['required', 'in:in,out'],
            'quantity'       => ['required', 'integer', 'min:1'],
            'reason'         => ['required', 'string', 'max:100'],
            'notes'          => ['nullable', 'string'],
        ]);

        $isLossOrDamage = preg_match('/(rusak|hilang)/i', $validated['reason']) === 1;
        if ($validated['type'] === 'out' && $validated['quantity'] >= 10 && $isLossOrDamage) {
            $notesLength = mb_strlen(trim((string) ($validated['notes'] ?? '')));
            if ($notesLength < 15) {
                throw ValidationException::withMessages([
                    'notes' => ['Catatan wajib diisi minimal 15 karakter untuk barang rusak atau hilang sebanyak 10 unit atau lebih.'],
                ]);
            }
        }

        $adjustment = DB::transaction(function () use ($validated) {
            $item = Item::lockForUpdate()->findOrFail($validated['item_id']);

            if ($validated['type'] === 'out' && $validated['quantity'] > $item->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ["Jumlah pengurangan ({$validated['quantity']}) melebihi sisa stok saat ini ({$item->quantity})."],
                ]);
            }

            $item->quantity = $validated['type'] === 'in'
                ? $item->quantity + $validated['quantity']
                : $item->quantity - $validated['quantity'];
            $item->save();

            return StockAdjustment::create($validated);
        });

        return response()->json([
            'message' => 'Penyesuaian stok berhasil dicatat.',
            'data'    => $adjustment->load('item:id,name,sku,quantity'),
        ], 201);
    }
}
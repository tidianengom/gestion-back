<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class StockService
{
    public function addStock(array $data, int $userId): StockEntry
    {
        return DB::transaction(function () use ($data, $userId) {

            $product = Product::query()
                ->whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = (int) $data['quantity'];

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'La quantité doit être supérieure à zéro.',
                ]);
            }

            $entry = StockEntry::create([
                'product_id' => $product->id,
                'user_id' => $userId,
                'quantity' => $quantity,
                'purchase_price' => $data['purchase_price'],
                'entry_date' => $data['entry_date'] ?? now(),
                'note' => $data['note'] ?? null,
            ]);

            $product->increment('quantity', $quantity);

            return $entry->load('product', 'user');
        });
    }

    public function getLowStockProducts()
    {
        return Product::query()
            ->where('is_active', true)
            ->whereColumn('quantity', '<=', 'min_stock')
            ->with('category')
            ->orderBy('quantity')
            ->get();
    }
}

<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function createSale(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {

            $saleItems = [];
            $totalAmount = 0;

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "Un produit est introuvable ou inactif.",
                    ]);
                }

                $quantity = (int) $item['quantity'];

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "La quantité doit être supérieure à zéro.",
                    ]);
                }

                if ($product->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuffisant pour {$product->name}.",
                    ]);
                }

                $unitPrice = (float) $product->selling_price;
                $subtotal = round($unitPrice * $quantity, 2);

                $saleItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];

                $totalAmount += $subtotal;
            }

            $sale = Sale::create([
                'user_id' => $userId,
                'reference' => 'VTE-' . now()->format('YmdHis') . '-' . strtoupper(substr(uniqid(), -5)),
                'total_amount' => $totalAmount,
                'payment_method' => $data['payment_method'],
                'sale_date' => now(),
            ]);

            foreach ($saleItems as $item) {
                $sale->items()->create([
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['product']->decrement('quantity', $item['quantity']);
            }

            return $sale->load('items.product', 'user');
        });
    }
}

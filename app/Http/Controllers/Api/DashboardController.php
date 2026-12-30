<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockEntry;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $lowStockProducts = Product::with('category:id,name')
            ->where('is_active', true)
            ->whereColumn('quantity', '<=', 'min_stock')
            ->orderBy('quantity')
            ->limit(10)
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'reference' => $product->reference,
                'name' => $product->name,
                'quantity' => $product->quantity,
                'min_stock' => $product->min_stock,
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                ] : null,
            ]);

        $recentSales = Sale::with('user:id,name')
            ->latest('sale_date')
            ->limit(5)
            ->get()
            ->map(fn ($sale) => [
                'id' => $sale->id,
                'reference' => $sale->reference,
                'total_amount' => $sale->total_amount,
                'payment_method' => $sale->payment_method,
                'sale_date' => $sale->sale_date,
                'user' => $sale->user ? [
                    'id' => $sale->user->id,
                    'name' => $sale->user->name,
                ] : null,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'total_products' => Product::count(),
                'total_categories' => Category::count(),

                'low_stock_count' => Product::where('is_active', true)
                    ->whereColumn('quantity', '<=', 'min_stock')
                    ->count(),

                'total_stock_units' => Product::sum('quantity'),

                'today_sales_count' => Sale::whereDate(
                    'sale_date',
                    today()
                )->count(),

                'today_revenue' => Sale::whereDate(
                    'sale_date',
                    today()
                )->sum('total_amount'),

                'total_sales_count' => Sale::count(),
                'total_stock_entries' => StockEntry::count(),

                'low_stock_products' => $lowStockProducts,
                'recent_sales' => $recentSales,
            ],
        ]);
    }
}

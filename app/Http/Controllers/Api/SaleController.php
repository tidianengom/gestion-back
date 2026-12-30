<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(
        private SaleService $saleService
    ) {}

    public function index(Request $request)
    {
        $sales = Sale::with(['items.product', 'user'])
            ->when($request->payment_method, fn ($q, $method) =>
                $q->where('payment_method', $method)
            )
            ->latest('sale_date')
            ->paginate(15);

        return SaleResource::collection($sales);
    }

    public function store(StoreSaleRequest $request): JsonResponse
    {
        $sale = $this->saleService->createSale(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Vente enregistrée avec succès.',
            'data' => new SaleResource($sale),
        ], 201);
    }

    public function show(Sale $sale): SaleResource
    {
        return new SaleResource(
            $sale->load(['items.product', 'user'])
        );
    }
}

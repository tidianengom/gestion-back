<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockEntryRequest;
use App\Http\Resources\StockEntryResource;
use App\Models\StockEntry;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockEntryController extends Controller
{
    public function __construct(
        private StockService $stockService
    ) {}

    public function index(Request $request)
    {
        $entries = StockEntry::with(['product', 'user'])
            ->when($request->product_id, fn ($q, $id) =>
                $q->where('product_id', $id)
            )
            ->latest('entry_date')
            ->paginate(15);

        return StockEntryResource::collection($entries);
    }

    public function store(StoreStockEntryRequest $request): JsonResponse
    {
        $entry = $this->stockService->addStock(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Entrée de stock enregistrée.',
            'data' => new StockEntryResource($entry),
        ], 201);
    }

    public function show(StockEntry $stockEntry): StockEntryResource
    {
        return new StockEntryResource(
            $stockEntry->load(['product', 'user'])
        );
    }
}

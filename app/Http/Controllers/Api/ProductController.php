<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->input('q')
            ?? $request->input('search')
            ?? '';

        $context = $request->input('context');

        $cacheKey = 'products_search_v2_' . md5(
                json_encode([$query, $context])
            );

        $searchProducts = function () use ($query, $context) {

            $products = Product::query()
                ->with(['unit']);

            // Ordering and Receiving must include out-of-stock products.
            if ($context === 'receiving') {
                $products->where('is_active', true);
            } else {
                $products->where('quantity', '>', 0);
            }

            return $products
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($search) use ($query) {
                        $search->where('name', 'like', "%{$query}%")
                            ->orWhere('sku', 'like', "%{$query}%")
                            ->orWhere('catalog_number', 'like', "%{$query}%")
                            ->orWhere('primer_probe_id', 'like', "%{$query}%");
                    });
                })
                ->limit(50)
                ->get()
                ->map(function ($product) {
                    return [
                        'value' => $product->id,
                        'id' => $product->id,
                        'text' => $product->name,
                        'name' => $product->name,
                        'price' => $product->purchase_price,
                        'selling_price' => $product->selling_price,
                        'sku' => $product->sku,
                        'catalog_number' => $product->catalog_number,
                        'primer_probe_id' => $product->primer_probe_id,
                        'quantity' => $product->quantity,
                        'unit' => $product->unit ? [
                            'symbol' => $product->unit->symbol,
                            'name' => $product->unit->name,
                        ] : null,
                    ];
                });
        };

        // Inventory operations require fresh search results.
        if (in_array($context, ['usage', 'receiving'], true)) {
            return response()->json($searchProducts());
        }

        // Preserve caching for other application functionality.
        $products = Cache::remember(
            $cacheKey,
            300,
            $searchProducts
        );

        return response()->json($products);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private function baseQuery()
    {
        return Product::query()
            ->where('is_active', true)
            ->with('category')
            ->withMin('variants as min_price', 'price')
            ->withMax('variants as max_price', 'price')
            ->withSum('variants as total_stock', 'stock');
    }

    public function index(Request $request)
    {
        $f = $request->validate([
            'search'    => 'nullable|string|max:100',
            'category'  => 'nullable|string|max:100',
            'min_price' => 'nullable|integer|min:0',
            'max_price' => 'nullable|integer|min:0',
            'size'      => 'nullable|string|max:10',
            'color'     => 'nullable|string|max:30',
            'sort'      => 'nullable|in:newest,price_asc,price_desc,name',
            'per_page'  => 'nullable|integer|min:1|max:50',
        ]);

        $query = $this->baseQuery()
            ->with(['images' => fn ($q) => $q->where('is_primary', true)]);

        if (!empty($f['search'])) {
            $query->where('name', 'like', '%' . $f['search'] . '%');
        }

        if (!empty($f['category'])) {
            $query->whereHas('category', function ($q) use ($f) {
                $q->where('slug', $f['category'])
                  ->orWhereHas('parent', fn ($p) => $p->where('slug', $f['category']));
            });
        }

        if (isset($f['min_price']) || isset($f['max_price']) || !empty($f['size']) || !empty($f['color'])) {
            $query->whereHas('variants', function ($q) use ($f) {
                if (isset($f['min_price'])) $q->where('price', '>=', $f['min_price']);
                if (isset($f['max_price'])) $q->where('price', '<=', $f['max_price']);
                if (!empty($f['size']))     $q->where('size', $f['size']);
                if (!empty($f['color']))    $q->where('color', $f['color']);
            });
        }

        match ($f['sort'] ?? 'newest') {
            'price_asc'  => $query->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'name'       => $query->orderBy('name'),
            default      => $query->latest(),
        };

        return ProductResource::collection(
            $query->paginate($f['per_page'] ?? 12)->withQueryString()
        );
    }

    public function show(string $slug)
    {
        $product = $this->baseQuery()
            ->with(['variants', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
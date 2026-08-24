<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->active()
            ->with(['category', 'gallery'])
            ->withCount('reviews')
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('title', 'like', '%'.$request->string('q').'%');
            })
            // Filter tab kategori via slug; tanpa param = tampilkan SEMUA produk.
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('category', function ($relation) use ($request) {
                    $relation->where('slug', $request->string('category')->toString());
                });
            })
            ->when($request->filled('sort'), function ($query) use ($request) {
                match ($request->string('sort')->toString()) {
                    'price_asc' => $query->orderBy('price'),
                    'price_desc' => $query->orderByDesc('price'),
                    default => $query->latest(),
                };
            }, function ($query) {
                $query->latest();
            })
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category',
            'gallery',
            'reviews' => fn ($query) => $query->where('is_approved', true)->with('user'),
        ]);

        return view('catalog.show', [
            'product' => $product,
            'averageRating' => round($product->reviews->avg('rating'), 1),
            'galleryUrls' => $product->gallery_urls,
        ]);
    }
}

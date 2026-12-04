<?php

namespace App\Http\Controllers;

use App\Models\Market;
use App\Models\Product;
use Illuminate\Http\Request;

class MarketController extends Controller
{
    public function index()
    {
        $markets = Market::where('is_active', true)->orderBy('name')->get();
        return view('markets.index', compact('markets'));
    }

    public function catalog(Request $request, Market $market)
    {
        abort_unless($market->is_active, 404);

        // Daftar kategori diambil dari SELURUH produk aktif pasar, tidak hanya halaman saat ini.
        $baseQuery = Product::query()
            ->where('is_archived', false)
            ->whereHas('shop', function ($query) use ($market) {
                $query->where('market_id', $market->id)
                    ->where('is_active', true)
                    ->whereHas('seller', fn ($seller) => $seller->where('status', 'active'));
            });

        $categories = (clone $baseQuery)->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category');

        $q = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $q = mb_substr($q, 0, 100);
        $category = mb_substr($category, 0, 60);

        $query = $baseQuery->with('shop');
        if ($category !== '') {
            $query->where('category', $category);
        }
        if ($q !== '') {
            $query->where('name', 'like', '%'.$q.'%');
        }

        $products = $query->latest()->paginate(12)->withQueryString();
        return view('markets.catalog', compact('market', 'products', 'categories', 'q', 'category'));
    }

    public function product(Product $product)
    {
        abort_if(
            $product->is_archived || !$product->shop->is_active
            || !$product->shop->market->is_active
            || $product->shop->seller->status !== 'active',
            404
        );
        return view('products.show', compact('product'));
    }
}
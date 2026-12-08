<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $lowStockThreshold = 5;

        $summary = [
            'total_products' => null,
            'active_products' => null,
            'low_stock_products' => null,
            'categories' => null,
        ];

        $lowStockProducts = [];

        if ($request->user()->can('manage-products')) {
            $summary['total_products'] = Product::count();
            $summary['active_products'] = Product::where('is_active', true)
                ->count();
            $summary['low_stock_products'] = Product::where('is_active', true)
                ->where('available_stock', '<=', $lowStockThreshold)
                ->count();
            
            $lowStockProducts = Product::select('id', 'name', 'available_stock')
                ->where('is_active', true)
                ->where('available_stock', '<=', $lowStockThreshold)
                ->orderBy('available_stock')
                ->orderBy('name')
                ->orderBy('id')
                ->limit(5)
                ->get();
        }

        if ($request->user()->can('manage-categories')) {
            $summary['categories'] = Category::count();
        }

        return Inertia::render('admin/dashboard', [
            'summary' => $summary,
            'lowStockThreshold' => $lowStockThreshold,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}

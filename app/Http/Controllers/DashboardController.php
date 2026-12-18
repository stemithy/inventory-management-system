<?php

namespace App\Http\Controllers;

use App\Models\InventoryUsage;
use App\Services\DashboardStatsService;

class DashboardController extends Controller
{
    public function index(DashboardStatsService $service)
    {
        $overview = $service->getInventoryOverview();

        $lowStockProducts = $service->getLowStockProducts(10);

        $recentUsages = InventoryUsage::with([
            'creator',
            'items.product.unit',
        ])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'overview',
            'lowStockProducts',
            'recentUsages'
        ));
    }
}

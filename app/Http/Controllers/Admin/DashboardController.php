<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalProducts = Product::active()->count();
        $totalOrders   = Order::count();
        $totalRevenue  = Order::where('payment_status', 'paid')->sum('total_amount');
        $recentOrders  = Order::with('user')->latest()->take(5)->get();

        // Last 7 days orders for chart
        $chartData = Order::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays(6))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        $chartLabels = collect(range(6, 0))->map(fn($d) => now()->subDays($d)->format('M d'))->toArray();
        $chartValues = collect(range(6, 0))->map(fn($d) => $chartData[now()->subDays($d)->format('Y-m-d')] ?? 0)->toArray();

        $pendingOrders = Order::where('order_status', 'pending')->count();
        $totalCustomers = User::where('role', 'customer')->count();
        $lowStock = Product::active()->where('stock_quantity', '<', 5)->orderBy('stock_quantity')->take(6)->get();
        $topProducts = \App\Models\OrderItem::select('product_name', DB::raw('SUM(quantity) as sold'), DB::raw('SUM(line_total) as revenue'))
            ->whereHas('order', fn ($q) => $q->where('order_status', '!=', 'cancelled'))
            ->groupBy('product_name')->orderByDesc('sold')->take(5)->get();
        $subscribers = \App\Models\NewsletterSubscriber::count();
        $aiStats = [
            'total'   => \App\Models\AiChatLog::count(),
            'week'    => \App\Models\AiChatLog::where('created_at', '>=', now()->subDays(7))->count(),
            'byFeature' => \App\Models\AiChatLog::select('feature', DB::raw('COUNT(*) as c'))->groupBy('feature')->pluck('c', 'feature'),
            'enabled' => app(\App\Services\AiClient::class)->enabled(),
            'model'   => config('services.ai.model'),
        ];
        $recentQuestions = \App\Models\AiChatLog::where('feature', 'chat')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalProducts', 'totalOrders', 'totalRevenue',
            'recentOrders', 'chartLabels', 'chartValues',
            'pendingOrders', 'totalCustomers', 'lowStock', 'topProducts', 'subscribers', 'aiStats', 'recentQuestions'
        ));
    }
}

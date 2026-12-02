@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
{{-- STAT CARDS --}}
<div class="row g-4 mb-4">
    @php
        $cards = [
            ['Total Revenue (Paid)', 'Rs. ' . number_format($totalRevenue), '💰', '#FFF3E0', null],
            ['Total Orders', $totalOrders, '📦', '#E3F2FD', route('admin.orders.index')],
            ['Pending Orders', $pendingOrders, '⏳', '#FFF8E1', route('admin.orders.index', ['status' => 'pending'])],
            ['Active Products', $totalProducts, '🌿', '#E8F5E9', route('admin.products.index')],
            ['Customers', $totalCustomers, '👥', '#F3E5F5', route('admin.users.index')],
            ['Newsletter Subscribers', $subscribers, '✉️', '#E0F7FA', null],
        ];
    @endphp
    @foreach($cards as [$label, $value, $icon, $bg, $link])
    <div class="col-sm-6 col-xl-4 col-xxl-2">
        <{{ $link ? 'a href='.$link : 'div' }} class="stat-card card shadow-sm p-3 h-100 text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <div class="icon-box flex-shrink-0" style="background:{{ $bg }}">{{ $icon }}</div>
                <div>
                    <p class="text-muted small mb-0">{{ $label }}</p>
                    <h4 class="fw-bold mb-0">{{ $value }}</h4>
                </div>
            </div>
        </{{ $link ? 'a' : 'div' }}>
    </div>
    @endforeach
</div>

{{-- CHART + RECENT ORDERS --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h6 class="fw-bold mb-3">Orders — Last 7 Days</h6>
            <canvas id="ordersChart" height="140" aria-label="Orders per day, last 7 days" role="img"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0">Recent Orders</h6>
                <a href="{{ route('admin.orders.index') }}" class="small text-success">View all</a>
            </div>
            @forelse($recentOrders as $order)
            <a href="{{ route('admin.orders.show', $order) }}" class="d-flex align-items-center justify-content-between mb-3 text-decoration-none text-dark">
                <div>
                    <p class="fw-semibold mb-0 small">{{ $order->order_number }}</p>
                    <p class="text-muted mb-0" style="font-size:.78rem">{{ $order->user?->name ?? $order->full_name }} · {{ $order->created_at->diffForHumans() }}</p>
                </div>
                <div class="text-end">
                    <p class="fw-bold small mb-0">Rs. {{ number_format($order->total_amount) }}</p>
                    <span class="badge bg-{{ $order->status_badge }}" style="font-size:.7rem">{{ $order->order_status }}</span>
                    <span class="badge bg-{{ $order->payment_badge }}" style="font-size:.7rem">{{ $order->payment_status }}</span>
                </div>
            </a>
            @empty
            <p class="text-muted small mb-0">No orders yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- LOW STOCK --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle text-warning me-1"></i>Low Stock</h6>
                <a href="{{ route('admin.products.index', ['stock' => 'low']) }}" class="small text-success">See all</a>
            </div>
            @forelse($lowStock as $p)
            <a href="{{ route('admin.products.edit', $p) }}" class="d-flex justify-content-between align-items-center mb-2 text-decoration-none text-dark small">
                <span>{{ $p->name }}</span>
                <span class="badge {{ $p->stock_quantity == 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $p->stock_quantity }} left</span>
            </a>
            @empty
            <p class="text-muted small mb-0">✅ All products are well stocked.</p>
            @endforelse
        </div>
    </div>

    {{-- TOP SELLERS --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-trophy text-success me-1"></i>Top Sellers</h6>
            @forelse($topProducts as $i => $tp)
            <div class="d-flex justify-content-between align-items-center mb-2 small">
                <span><span class="text-muted me-1">{{ $i + 1 }}.</span>{{ $tp->product_name }}</span>
                <span class="text-muted">{{ $tp->sold }} sold · <strong class="text-dark">Rs. {{ number_format($tp->revenue) }}</strong></span>
            </div>
            @empty
            <p class="text-muted small mb-0">No sales yet.</p>
            @endforelse
        </div>
    </div>

    {{-- AI INSIGHTS --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-robot text-success me-1"></i>AI Assistant</h6>
                @if($aiStats['enabled'])
                    <span class="badge bg-success">LLM · {{ $aiStats['model'] }}</span>
                @else
                    <a href="{{ route('admin.settings.index') }}" class="badge bg-secondary text-decoration-none">Offline mode</a>
                @endif
            </div>
            <div class="d-flex gap-3 mb-3 small">
                <div><div class="fw-bold fs-5">{{ $aiStats['total'] }}</div><div class="text-muted">total requests</div></div>
                <div><div class="fw-bold fs-5">{{ $aiStats['week'] }}</div><div class="text-muted">last 7 days</div></div>
            </div>
            <div class="d-flex flex-wrap gap-1 mb-3">
                @foreach(['chat' => 'Chatbot', 'finder' => 'Plant Finder', 'doctor' => 'Plant Doctor', 'description' => 'Descriptions'] as $k => $label)
                <span class="badge bg-light text-dark border">{{ $label }}: {{ $aiStats['byFeature'][$k] ?? 0 }}</span>
                @endforeach
            </div>
            <p class="small fw-semibold mb-1">What customers are asking</p>
            @forelse($recentQuestions as $q)
            <p class="small text-muted mb-1 text-truncate" title="{{ $q->prompt }}">“{{ $q->prompt }}”</p>
            @empty
            <p class="small text-muted mb-0">No questions yet.</p>
            @endforelse
        </div>
    </div>
</div>

@section('scripts')
<script>
const ctx = document.getElementById('ordersChart').getContext('2d');
new Chart(ctx, {
    type:'bar',
    data:{
        labels: @json($chartLabels),
        datasets:[{
            label:'Orders',
            data: @json($chartValues),
            backgroundColor:'rgba(46,125,50,0.7)',
            borderRadius:8,
        }]
    },
    options:{ plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{stepSize:1}}} }
});
</script>
@endsection
@endsection

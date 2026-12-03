@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="workspace-heading"><div><h2>Uma visão da sua loja</h2><p>Os números que ajudam a decidir o próximo passo.</p></div><span class="subtle-tag"><i data-lucide="calendar-days" aria-hidden="true"></i> {{ today()->subDays(6)->format('d/m') }} a {{ today()->format('d/m/Y') }}</span></div>
    <section class="overview-grid" aria-label="Indicadores da loja">
        <article class="card metric-card"><div class="metric-top"><span>Vendas nos últimos 7 dias</span><i data-lucide="wallet" aria-hidden="true"></i></div><strong class="metric-value">R$ {{ number_format($revenue, 2, ',', '.') }}</strong><p>Apenas vendas concluídas</p></article>
        <article class="card metric-card"><div class="metric-top"><span>Vendas concluídas</span><i data-lucide="shopping-bag" aria-hidden="true"></i></div><strong class="metric-value">{{ $orders }}</strong><p>Ticket médio: R$ {{ number_format($orders ? $revenue / $orders : 0, 2, ',', '.') }}</p></article>
        <article class="card metric-card"><div class="metric-top"><span>Unidades em estoque</span><i data-lucide="package" aria-hidden="true"></i></div><strong class="metric-value">{{ number_format($units, 0, ',', '.') }}</strong><p>{{ $counts['total_products'] }} produtos cadastrados</p></article>
        <article class="card metric-card metric-card--attention"><div class="metric-top"><span>Precisam de reposição</span><i data-lucide="triangle-alert" aria-hidden="true"></i></div><strong class="metric-value">{{ $counts['low_stock'] }}</strong><p>{{ $counts['out_of_stock'] }} {{ $counts['out_of_stock'] === 1 ? 'produto sem estoque' : 'produtos sem estoque' }}</p></article>
    </section>

    <div class="dashboard-charts">
        <section class="panel revenue-panel" aria-labelledby="revenue-title">
            <div class="panel__header"><div><h2 id="revenue-title">Vendas ao longo da semana</h2><p class="section-description">Valor vendido por dia nos últimos 7 dias.</p></div><span class="chart-key"><span></span> Vendas em R$</span></div>
            @php $chartMax = max(1, $salesChart->max('revenue')); @endphp
            <div class="sales-chart" role="img" aria-label="Vendas diárias. {{ $salesChart->map(fn ($day) => $day['label'].': R$ '.number_format($day['revenue'], 2, ',', '.'))->implode('; ') }}">
                @foreach ($salesChart as $day)
                    <div class="sales-chart__column"><span class="sales-chart__value">{{ number_format($day['revenue'], 2, ',', '.') }}</span><div class="sales-chart__track"><div class="sales-chart__bar {{ $loop->last ? 'sales-chart__bar--today' : '' }}" style="height: {{ $day['revenue'] > 0 ? max(2, $day['revenue'] / $chartMax * 100) : 0 }}%"></div></div><span class="sales-chart__label">{{ $day['label'] }}</span><span class="sales-chart__day">{{ $loop->last ? 'Hoje' : '' }}</span></div>
                @endforeach
            </div>
            <p class="chart-footnote">{{ $orders ? 'Vendas canceladas não entram neste gráfico.' : 'Nenhuma venda concluída neste período. Os valores aparecerão aqui conforme você vender.' }}</p>
        </section>
        <section class="panel" aria-labelledby="health-title">
            <div><h2 id="health-title">Situação do estoque</h2><p class="section-description">Disponibilidade atual dos produtos.</p></div>
            @php
                $total = max(1, $counts['total_products']);
                $healthyPercent = $stockHealth['healthy'] / $total * 100;
                $lowEnd = ($stockHealth['healthy'] + $stockHealth['low']) / $total * 100;
            @endphp
            <div class="stock-donut" role="img" aria-label="{{ $stockHealth['healthy'] }} produtos com estoque saudável, {{ $stockHealth['low'] }} com estoque baixo e {{ $stockHealth['empty'] }} sem estoque." style="background: {{ $counts['total_products'] ? 'conic-gradient(#548678 0% '.$healthyPercent.'%, #d3a65c '.$healthyPercent.'% '.$lowEnd.'%, #bb547d '.$lowEnd.'% 100%)' : '#eee8ed' }}"><div><strong>{{ $counts['total_products'] }}</strong><span>produtos</span></div></div>
            <ul class="chart-legend"><li><span><i class="legend-dot legend-dot--green"></i> Estoque saudável</span><strong>{{ $stockHealth['healthy'] }}</strong></li><li><span><i class="legend-dot legend-dot--amber"></i> Estoque baixo</span><strong>{{ $stockHealth['low'] }}</strong></li><li><span><i class="legend-dot legend-dot--rose"></i> Sem estoque</span><strong>{{ $stockHealth['empty'] }}</strong></li></ul>
            <p class="chart-footnote">Estoque baixo: saldo positivo no mínimo definido ou abaixo dele.</p>
        </section>
    </div>
    <div class="dashboard-details">
        <section class="panel" aria-labelledby="bestsellers-title"><div class="panel__header"><div><h2 id="bestsellers-title">Produtos mais vendidos</h2><p class="section-description">Top 5 em unidades nos últimos 7 dias.</p></div><span class="section-icon"><i data-lucide="chart-no-axes-column-increasing" aria-hidden="true"></i></span></div>
            <div class="ranking-list">
                @forelse ($topProducts as $product)
                    <div class="ranking-item"><div><strong>{{ $product->name }}</strong><span>{{ $product->units }} un.</span></div><div class="ranking-track" aria-hidden="true"><span style="width: {{ $product->units / max(1, $topProducts->max('units')) * 100 }}%"></span></div></div>
                @empty
                    <div class="empty-state empty-state--compact"><i data-lucide="shopping-bag" aria-hidden="true"></i><strong>As próximas vendas contam</strong><p>Veja aqui quais produtos têm mais saída.</p></div>
                @endforelse
            </div>
        </section>
        <section class="panel" aria-labelledby="restock-title"><div class="panel__header"><div><h2 id="restock-title">Atenção à reposição</h2><p class="section-description">Produtos com os menores saldos.</p></div><a class="text-action" href="{{ route('stock.index') }}">Ver estoque</a></div>
            <ul class="restock-list">
                @forelse ($restock as $product)
                    <li><div><strong>{{ $product->name }}</strong><span>{{ $product->category?->name }} · Mínimo: {{ $product->minimum_stock }}</span></div><span class="status-badge {{ $product->quantity === 0 ? 'status-badge--rose' : 'status-badge--amber' }}">{{ $product->quantity }} un.</span></li>
                @empty
                    <li class="empty-state empty-state--compact"><i data-lucide="package-check" aria-hidden="true"></i><strong>{{ $counts['total_products'] ? 'Tudo em dia por aqui' : 'Seu estoque ainda está vazio' }}</strong><p>{{ $counts['total_products'] ? 'Nenhum produto precisa de reposição agora.' : 'Cadastre produtos para acompanhar seus saldos.' }}</p></li>
                @endforelse
            </ul>
        </section>
    </div>
    <details class="panel recent-activity"><summary>Atividade recente <span>Últimas movimentações e vendas</span></summary><div class="activity-grid"><div><h3>Movimentações de estoque</h3>@forelse ($stocks as $movement)<div class="activity-row"><strong>{{ $movement->product->name }}</strong><span>{{ $movement->type === 'entry' ? 'Entrada' : 'Saída' }} de {{ $movement->quantity }} · {{ $movement->user->name }} · {{ $movement->created_at->format('d/m H:i') }}</span></div>@empty<p class="section-description">Nenhuma movimentação registrada.</p>@endforelse</div><div><h3>Histórico de vendas</h3>@forelse ($sales as $sale)<div class="activity-row"><strong>Venda #{{ $sale->id }} · R$ {{ number_format($sale->total_price, 2, ',', '.') }} @if ($sale->status === 'canceled')<span class="status-badge status-badge--rose">Cancelada</span>@endif</strong><span>{{ $sale->user->name }} · {{ \Illuminate\Support\Carbon::parse($sale->sale_date)->format('d/m H:i') }}</span></div>@empty<p class="section-description">Nenhuma venda registrada.</p>@endforelse</div></div></details>
@endsection

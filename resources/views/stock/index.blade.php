@extends('layouts.app')

@section('title', 'Estoque')

@section('content')
    <div class="workspace-heading">
        <div><h2>Estoque em dia</h2><p>Registre entradas e saídas e acompanhe cada movimentação.</p></div>
        <span class="subtle-tag"><i data-lucide="package" aria-hidden="true"></i> Controle de estoque</span>
    </div>
    @if (session('success'))
        <div class="notice notice--success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice--error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="stock-workspace {{ auth()->user()->isAdmin() ? '' : 'stock-workspace--readonly' }}">
        @if (auth()->user()->isAdmin())
            <section class="panel movement-panel" aria-labelledby="movement-title">
                <div class="section-heading"><span class="section-icon"><i data-lucide="package-plus" aria-hidden="true"></i></span><div><h2 id="movement-title">Nova movimentação</h2><p>Atualize a quantidade de um produto.</p></div></div>
                <form method="POST" action="{{ route('stock.store') }}" class="form-stack" data-stock-form>
                    @csrf
                    <div class="product-picker" data-product-picker data-url="{{ route('stock.products') }}">
                        <label class="field-label" for="product-search">Buscar produto</label>
                        <div class="search-field"><i data-lucide="search" aria-hidden="true"></i><input id="product-search" type="search" placeholder="Nome ou código de barras" autocomplete="off" maxlength="100" role="combobox" aria-autocomplete="list" aria-controls="product-results" aria-expanded="false" aria-describedby="product-search-status"></div>
                        <input type="hidden" name="product_id" value="{{ $selectedProduct?->id }}" data-product-id>
                        <div id="product-results" class="product-results" role="listbox" aria-label="Produtos encontrados" hidden></div>
                        <p id="product-search-status" class="field-help" role="status">Digite para encontrar um produto.</p>
                        <div class="selected-product" data-selected-product @if (!$selectedProduct) hidden @endif>
                            <span class="eyebrow">Produto selecionado</span>
                            <strong data-selected-name>{{ $selectedProduct?->name }}</strong>
                            <span data-selected-detail>{{ $selectedProduct?->category?->name }} · {{ $selectedProduct?->quantity }} un. em estoque</span>
                            <button type="button" class="text-action" data-clear-product>Trocar produto</button>
                        </div>
                    </div>
                    <fieldset>
                        <legend class="field-label">Tipo de movimentação</legend>
                        <div class="movement-toggle">
                            <label><input type="radio" name="type" value="entry" @checked(old('type', 'entry') === 'entry')><span><i data-lucide="plus" aria-hidden="true"></i> Entrada</span></label>
                            <label><input type="radio" name="type" value="exit" @checked(old('type') === 'exit')><span><i data-lucide="minus" aria-hidden="true"></i> Saída</span></label>
                        </div>
                    </fieldset>
                    <div><label class="field-label" for="quantity">Quantidade</label><div class="quantity-field"><input class="form-input" id="quantity" type="number" name="quantity" value="{{ old('quantity') }}" min="1" step="1" placeholder="Ex.: 15" required><span>unidades</span></div></div>
                    <button type="submit" class="button button--full"><i data-lucide="check" aria-hidden="true"></i> Registrar movimentação</button>
                    <p class="field-help">O saldo é atualizado assim que você registra.</p>
                </form>
            </section>
        @endif
        <section class="panel history-panel" aria-labelledby="history-title">
            <div class="panel__header"><div><h2 id="history-title">Movimentações</h2><p class="section-description">Entradas e saídas registradas pela equipe.</p></div><span class="count-pill">{{ $stocks->total() }} {{ $stocks->total() === 1 ? 'registro' : 'registros' }}</span></div>
            <form method="GET" action="{{ route('stock.index') }}" class="history-filters">
                <div class="search-field"><i data-lucide="search" aria-hidden="true"></i><input type="search" name="search" aria-label="Buscar movimentações por produto" placeholder="Buscar por produto ou código" value="{{ $search }}" maxlength="100"></div>
                <select class="form-select" name="type" aria-label="Filtrar tipo de movimentação"><option value="">Todos os tipos</option><option value="entry" @selected($type === 'entry')>Entradas</option><option value="exit" @selected($type === 'exit')>Saídas</option></select>
                <button class="button button--secondary" type="submit">Filtrar</button>
                @if ($search !== '' || $type !== '')<a href="{{ route('stock.index') }}" class="text-action">Limpar</a>@endif
            </form>
            <div class="table-scroll">
                <table class="data-table"><caption class="sr-only">Histórico de movimentações do estoque</caption><thead><tr><th>Produto</th><th>Movimento</th><th>Responsável</th><th>Data</th></tr></thead><tbody>
                    @forelse ($stocks as $movement)
                        <tr><td><strong>{{ $movement->product->name }}</strong><span class="table-secondary">{{ $movement->product->barcode ?: 'Sem código de barras' }}</span></td><td><span class="status-badge {{ $movement->type === 'entry' ? 'status-badge--green' : 'status-badge--rose' }}">{{ $movement->type === 'entry' ? '+' : '−' }}{{ $movement->quantity }} un.</span><span class="table-secondary">{{ $movement->type === 'entry' ? 'Entrada' : 'Saída' }}</span></td><td>{{ $movement->user->name }}</td><td class="date-cell">{{ $movement->created_at->format('d/m/Y') }}<span class="table-secondary">{{ $movement->created_at->format('H:i') }}</span></td></tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><i data-lucide="package-search" aria-hidden="true"></i><strong>{{ $search !== '' || $type !== '' ? 'Nenhuma movimentação encontrada' : 'Seu histórico começa aqui' }}</strong><p>{{ $search !== '' || $type !== '' ? 'Tente outro produto ou remova os filtros.' : 'As entradas e saídas registradas aparecerão nesta lista.' }}</p></div></td></tr>
                    @endforelse
                </tbody></table>
            </div>
            @if ($stocks->hasPages())<div class="pagination-wrap">{{ $stocks->links() }}</div>@endif
        </section>
    </div>
@endsection

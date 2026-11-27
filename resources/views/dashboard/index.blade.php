@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="card-grid">
        <article class="card">
            <span class="card__label"> Produtos Cadastrados </span>
            <strong class="card__value"> {{ $counts['total_products'] }} </strong>
        </article>

        <article class="card">
            <span class="card__label"> Produtos em estoque baixo </span>
            <strong class="card__value"> 
                {{ $counts['low_stock'] }}
             </strong>
        </article>

        <article class="card">
            <span class="card__label"> Produtos fora de estoque </span>
            <strong class="card__value"> {{ $counts['out_of_stock'] }} </strong>
        </article>
    </section>

    <div class="flex justify-between gap-4 mt-6">
        <div class=" card p-4 rounded-lg shadow-md shadow-slate-900/5 w-2/3">
            <div>
                <span> Movimentações de produtos em estoque</span>
            </div> 

            <div class="mt-4 space-y-3 max-h-96 overflow-y-auto pr-2">
                @forelse ($stocks as $stockMovement)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <div class="flex justify-between">
                            <div>
                            <p class="font-semibold"> 
                                Movimentação #{{ $stockMovement->id }} - <br>
                                {{ $stockMovement->type === 'entry' ? 'Entrada' : 'Saída' }}: {{ $stockMovement->quantity }} ({{ $stockMovement->product->name }})
                            </p>
                            <p class="text-sm text-gray-500"> 
                                Realizada por: {{ $stockMovement->user->name }}
                            </p>
                            <p class="text-sm text-gray-500">
                                {{ $stockMovement->created_at->format('d/m/Y H:i:s') }}
                            </p>
                            </div>    
                        </div>
                    </div>
        @empty
            <p class="text-gray-500">
                Nenhuma movimentação de produtos realizada ainda.
            </p>
        @endforelse
            </div>
        </div>
        <div class="card p-4 rounded-lg shadow-md shadow-slate-900/5 w-2/3">
            <h2 class="mt-4 space-y-3">
                Histórico de vendas
            </h2>

            <div class="mt-4 space-y-3 max-h-96 overflow-y-auto pr-2">
                @forelse ($sales as $sale)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <div class="flex justify-between">
                            <div>
                            <p class="font-semibold"> Venda #{{ $sale->id }}</p>
                            
                            <p class="text-sm text-gray-500"> Realizada por: {{ $sale->user->name }}</p>

                            <p class="text-sm text-gray-500">
                            {{ $sale->sale_date }}
                            </p>
                            </div>    
                        <div class="flex justify-end">
                            <p class="font-bold">
                                @if ($sale->status === 'canceled')
                                    <span class="text-red-700">Cancelada</span>
                                @endif
                                R$ {{ number_format($sale->total_price, 2, ',', '.') }}
                            </p>
                        </div>
                        </div>
                    </div>
        @empty
            <p class="text-gray-500">
                Nenhuma venda realizada ainda.
            </p>
        @endforelse
            </div>
        </div>
    </div>
@endsection
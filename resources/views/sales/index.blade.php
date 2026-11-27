@extends('layouts.app')

@section('title', 'Vendas')

@section('content')

<div class="flex min-h-[calc(100vh-80px)]">

    {{-- ================= PRODUTOS ================= --}}
    <main class="w-2/3 overflow-y-auto p-6">

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">
                Nova venda
            </h1>

            <form id="barcodeForm" class="mt-4 flex max-w-xl items-end gap-2">
                <div class="grow">
                    <label for="saleBarcode" class="mb-2 block text-sm font-medium">Código de barras</label>
                    <input id="saleBarcode" maxlength="64" autocomplete="off" autofocus required
                        placeholder="Leia ou digite o código e pressione Enter"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                </div>
                <button type="submit" class="button">Adicionar</button>
            </form>
            <p id="barcodeFeedback" aria-live="polite" class="mt-2 min-h-6 text-sm text-slate-600"></p>
            <label for="saleSearch" class="mb-2 block text-sm font-medium">Pesquisar produto</label>
            <input id="saleSearch" type="search" autocomplete="off" placeholder="Nome ou código de barras"
                class="w-full max-w-xl rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">

            @if (session('success'))
                <p role="status" class="mt-3 text-green-700">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="mt-3 text-red-700">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>


        {{-- GRID DE PRODUTOS --}}
        <div class="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-5">

    @foreach ($products as $product)

    <div data-sale-product class="@container group relative overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">

        {{-- Imagem --}}
        <div class="aspect-square overflow-hidden bg-slate-100">
            @if ($product->image)
                <img
                    src="{{ $product->imageUrl() }}"
                    alt="{{ $product->name }}"
                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                >
            @else
                <div class="flex h-full flex-col items-center justify-center text-slate-400">
                    <span class="text-3xl">📷</span>
                    <span class="mt-2 text-sm">
                        Sem imagem
                    </span>
                </div>
            @endif
        </div>

        {{-- Informações --}}
        <div class="p-4">

            <h3 class="truncate text-lg font-bold text-slate-900">
                {{ $product->name }}
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                {{ $product->category->name }}
            </p>

            <div class="mt-3 flex flex-col gap-1 @[15rem]:flex-row @[15rem]:items-center @[15rem]:justify-between">

                <span class="whitespace-nowrap text-lg font-bold text-pink-600">
                    R$ {{ number_format($product->price, 2, ',', '.') }}
                </span>

                <span class="text-sm text-slate-500">
                    Estoque: {{ $product->quantity }}
                </span>

            </div>

            {{-- Botão adicionar --}}
            <button
                type="button"
                class="product-card mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-pink-600 py-3 font-semibold text-white transition hover:bg-pink-700"
                data-id="{{ $product->id }}"
                data-barcode="{{ $product->barcode }}"
                data-name="{{ $product->name }}"
                data-price="{{ $product->price }}"
                data-stock="{{ $product->quantity }}"
                title="Adicionar ao carrinho"
            >
                <span class="text-xl">+</span>
                Adicionar
            </button>

        </div>

    </div>

@endforeach

        </div>

    </main>


    {{-- ================= CARRINHO ================= --}}
    <aside class="sticky top-0 flex h-screen w-1/3 min-w-[320px] max-w-[420px] flex-col bg-slate-800 p-6 text-white">

        <div class="mb-6">

            <h2 class="text-2xl font-bold">
                Carrinho
            </h2>

            <p class="text-sm text-slate-400">
                Produtos selecionados
            </p>

        </div>


        {{-- ITENS --}}
        <div
            id="cartItems"
            class="flex flex-1 flex-col gap-3 overflow-y-auto"
        >

            

        </div>


        {{-- TOTAL --}}
        <div class="mt-6 border-t border-slate-700 pt-5">

            <div class="flex items-center justify-between">

                <span class="text-slate-400">
                    Total
                </span>

                <span
                    id="cartTotal"
                    class="text-2xl font-bold"
                >
                    R$ 0,00
                </span>

            </div>

<form id="saleForm" method="POST" action="{{ route('sales.store') }}">
    @csrf
    <div id="saleInputs" data-items="{{ json_encode(old('items', [])) }}"></div>
    <button
        type="submit"
        id="finishSale" disabled
        class="mt-5 w-full rounded-xl bg-pink-600 py-4 font-bold transition hover:bg-pink-700"
    >
        Finalizar venda
    </button>
</form>

    </div>

    </aside>

</div>


@endsection

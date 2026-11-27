@extends('layouts.app')

@section('title', 'Estoque')

@section('content')
    <section class="panel">
        <div class="panel__header">
        </div>
            <br>

        @if (auth()->user()->isAdmin())
        <form method="POST" action="{{ route('stock.store') }}">
            @csrf
        <div id="MovementForm">
            <div>
                <select name="product_id" required>
                    <option value="">Selecione um produto</option>

                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <br>
            <div>
                <label>
                    <input
                    type="radio"
                    name="type"
                    value="entry"
                    @checked(old('type', 'entry') === 'entry')
                > Entrada
                </label>
                <label>
                    <input
                    type="radio"
                    name="type"
                    value="exit" @checked(old('type') === 'exit')
                > Saída
                </label>
            </div>
            <br>
            <div>
                <label for="quantity">Quantidade:</label>
                <input
                    type="number"
                    name="quantity" id="quantity" value="{{ old('quantity') }}"
                    placeholder="Ex: 15"
                    required
                    min="1"
                >
            </div>
            
                <br>

            <div>
                <button type="submit" class="button">Registrar</button>
            </div>
        </div>
    </form>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    <h2 class="mt-6 font-bold">Movimentos recentes</h2>
    <ul class="mt-3 space-y-2">
        @forelse ($stocks as $movement)
            <li>
                <strong>{{ $movement->product->name }}</strong>
                · {{ $movement->type === 'entry' ? 'Entrada' : 'Saída' }} de {{ $movement->quantity }}
                · {{ $movement->user->name }}
                · {{ $movement->created_at->format('d/m/Y H:i') }}
            </li>
        @empty
            <li>Nenhum movimento registrado.</li>
        @endforelse
    </ul>
    </section>
@endsection
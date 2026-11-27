@extends('layouts.app')

@section('title', 'Categorias')

@section('content')
    <section class="panel">
        <div class="panel__header">
            <div>
                <h2>Categorias</h2>
                @if (session('success'))
                    <p role="status" class="text-green-700">{{ session('success') }}</p>
                @endif
            </div>
            @if (auth()->user()->isAdmin())
                <a class="button" href="{{ route('categories.create') }}">Nova categoria</a>
            @endif
        </div>
    </section>


    <section class="panel mt-4">
        <div class="panel__header">
            <div>
                <h2> Categorias Cadastradas </h2>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 mt-6">
    @foreach ($categories as $category)

        <div class=" group relative flex min-h-32 overflow-hidden rounded-lg border border-slate-100 bg-white shadow-md shadow-slate-900/5 justify-center items-center">
                <h3 class="text-lg font-semibold text-slate-900 mb-5">
                    {{ $category->name }}
                </h3> 
            <div class="productsInStock bottom-0 center-0 absolute">

                @if ($category->products_count === 1)
                    <p> <strong> 1 </strong> produto</p>
                
                @else
                    <p><strong> {{ $category->products_count }} </strong> produtos</p>
                @endif
            </div>
        </div>

        

    @endforeach
</div>

@endsection
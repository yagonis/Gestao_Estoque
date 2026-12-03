@extends('layouts.app')

@section('title', 'Categorias')

@section('content')
    <div class="workspace-heading">
        <div><h2>Cada produto no seu lugar</h2><p>Organize seu catálogo de um jeito simples.</p></div>
        @if (auth()->user()->isAdmin())<a class="button" href="{{ route('categories.create') }}" data-open-category><i data-lucide="plus" aria-hidden="true"></i> Nova categoria</a>@endif
    </div>
    @if (session('success'))<div class="notice notice--success" role="status">{{ session('success') }}</div>@endif
    <section class="panel categories-panel" aria-label="Lista de categorias">
        <div class="category-toolbar"><span class="count-pill">{{ $categories->count() }} {{ $categories->count() === 1 ? 'categoria' : 'categorias' }}</span><div class="search-field"><i data-lucide="search" aria-hidden="true"></i><input type="search" placeholder="Buscar categoria" aria-label="Buscar categoria" data-category-search></div></div>
        <div class="category-grid">
            @foreach ($categories as $category)
                <article class="category-card" data-category-name="{{ $category->name }}"><span class="category-icon"><i data-lucide="tags" aria-hidden="true"></i></span><h3>{{ $category->name }}</h3><p><strong>{{ $category->products_count }}</strong> {{ $category->products_count === 1 ? 'produto' : 'produtos' }}</p></article>
            @endforeach
        </div>
        <div class="empty-state" data-category-empty @if ($categories->isNotEmpty()) hidden @endif><i data-lucide="tags" aria-hidden="true"></i><strong>{{ $categories->isEmpty() ? 'Seu catálogo começa aqui' : 'Nenhuma categoria encontrada' }}</strong><p>{{ $categories->isEmpty() ? 'Crie categorias para organizar seus produtos.' : 'Tente buscar por outro nome.' }}</p></div>
        <p class="sr-only" role="status" data-category-status></p>
    </section>
    @if (auth()->user()->isAdmin())
        <dialog class="category-dialog" id="category-dialog" aria-labelledby="category-dialog-title" aria-describedby="category-dialog-description" data-auto-open="{{ $errors->has('name') || request()->boolean('create') ? 'true' : 'false' }}">
            <div class="dialog-heading"><span class="section-icon"><i data-lucide="tags" aria-hidden="true"></i></span><button class="icon-button" type="button" aria-label="Fechar cadastro de categoria" data-close-category><i data-lucide="x" aria-hidden="true"></i></button></div>
            <h2 id="category-dialog-title">Nova categoria</h2><p id="category-dialog-description" class="section-description">Dê um nome para esse grupo de produtos.</p>
            <form method="POST" action="{{ route('categories.store') }}" class="form-stack">
                @csrf
                <div><label for="category-name" class="field-label">Nome da categoria</label><input id="category-name" class="form-input" name="name" type="text" placeholder="Ex.: Cuidados com a pele" value="{{ old('name') }}" maxlength="255" required autofocus @error('name') aria-invalid="true" aria-describedby="category-name-error" @enderror>@error('name')<p id="category-name-error" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div class="dialog-actions"><button type="button" class="button button--secondary" data-close-category>Cancelar</button><button type="submit" class="button">Criar categoria</button></div>
            </form>
        </dialog>
    @endif
@endsection

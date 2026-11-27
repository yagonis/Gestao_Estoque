@extends('layouts.app')

@section('title', 'Verificar e-mail')
@section('hideSidebar', true)

@section('content')
    <section class="mx-auto mt-16 max-w-lg space-y-5 rounded-3xl bg-white p-8 shadow">
        <h1 class="text-2xl font-bold">Confirme o e-mail de administrador</h1>
        <p>Envie um link para <strong>{{ auth()->user()->email }}</strong> e abra-o neste computador, no mesmo navegador.</p>
        @if (session('success'))
            <p role="status" class="text-green-700">{{ session('success') }}</p>
        @endif
        @error('email')
            <p role="alert" class="text-red-700">{{ $message }}</p>
        @enderror
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="button">Enviar link de verificação</button>
        </form>
        <details @if ($errors->has('replacement_email') || $errors->has('current_password')) open @endif>
            <summary class="cursor-pointer text-slate-700 underline">Corrigir e-mail</summary>
            <form method="POST" action="{{ route('verification.email.update') }}" class="mt-3 space-y-3">
                @csrf
                <div>
                    <label for="replacement_email" class="block text-sm font-medium">Novo e-mail</label>
                    <input id="replacement_email" name="replacement_email" type="email" value="{{ old('replacement_email') }}"
                        required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    @error('replacement_email') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="current_password" class="block text-sm font-medium">Senha atual</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                        required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    @error('current_password') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="button">Salvar e-mail</button>
            </form>
        </details>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-slate-700 underline">Sair</button>
        </form>
    </section>
@endsection

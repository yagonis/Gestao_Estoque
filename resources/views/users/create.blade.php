@extends('layouts.app')

@section('title', 'Novo usuário')

@section('content')
    <section class="panel max-w-xl">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-5" id="createUserForm">
            @csrf

            <div>
                <label class="block text-sm font-medium" for="role">Perfil</label>
                <select class="w-full rounded-xl border border-slate-200 px-4 py-3" name="role" id="role">
                    <option value="employee" @selected(old('role') !== 'admin')>Funcionário</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrador</option>
                </select>
                @error('role') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium" for="name">Nome</label>
                <input class="w-full rounded-xl border border-slate-200 px-4 py-3" id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
                @error('name') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
            </div>

            <div data-user-field="username">
                <label class="block text-sm font-medium" for="username">Nome de usuário</label>
                <input class="w-full rounded-xl border border-slate-200 px-4 py-3" id="username" name="username" value="{{ old('username') }}" minlength="3" maxlength="50" autocapitalize="none">
                @error('username') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
            </div>

            <div data-user-field="email">
                <label class="block text-sm font-medium" for="email">E-mail</label>
                <input class="w-full rounded-xl border border-slate-200 px-4 py-3" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255">
                @error('email') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium" for="password">Senha</label>
                <input class="w-full rounded-xl border border-slate-200 px-4 py-3" type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                @error('password') <p role="alert" class="text-red-700">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="button">Criar usuário</button>
        </form>
    </section>
@endsection

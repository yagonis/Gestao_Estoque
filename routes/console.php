<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('estoque:admin', function () {
    if (User::where('role', 'admin')->exists()) {
        $this->error('Já existe um administrador. Use a tela de usuários para cadastrar outro.');

        return 1;
    }

    $this->info('Cadastre a primeira conta de administrador.');
    $name = trim((string) $this->ask('Nome'));
    $email = Str::lower(trim((string) $this->ask('E-mail')));
    $password = $this->secret('Senha (mínimo de 8 caracteres)');
    $confirmation = $this->secret('Confirme a senha');

    $validation = Validator::make(
        ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', 'min:8', 'max:72'],
        ],
    );

    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $created = DB::transaction(function () use ($validation) {
        if (User::where('role', 'admin')->exists()) {
            return false;
        }

        User::create($validation->validated() + ['role' => 'admin']);

        return true;
    });

    if (! $created) {
        $this->error('Já existe um administrador.');

        return 1;
    }

    $this->info('Administrador cadastrado. Confirme o e-mail ao entrar.');

    return 0;
})->purpose('Cadastra o primeiro administrador sem senha padrão');

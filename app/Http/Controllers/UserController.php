<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Sales;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::orderBy('name')->get();

        return $request->is('api/*')
            ? UserResource::collection($users)
            : view('users.index', compact('users'));
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create($request->validated());

        return $request->is('api/*')
            ? (new UserResource($user))->response()->setStatusCode(201)
            : redirect()->route('users.index')->with('success', 'Usuário criado com sucesso!');
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $this->saveChanges($user, $data);

        return new UserResource($user);
    }

    public function updateUnverifiedEmail(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        if (is_string($request->input('replacement_email'))) {
            $request->merge(['replacement_email' => Str::lower($request->input('replacement_email'))]);
        }

        $data = $request->validate([
            'replacement_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'current_password' => ['required', 'current_password:web'],
        ]);

        $this->saveChanges($user, ['email' => $data['replacement_email']]);

        return redirect()->route('verification.notice')->with('success', 'E-mail atualizado. Envie um novo link de verificação.');
    }

    public function destroy(User $user)
    {
        abort_if($user->isAdmin(), 409, 'A conta de administrador precisa ser preservada.');
        abort_if(
            Sales::where('user_id', $user->id)->exists() || Stock::where('user_id', $user->id)->exists(),
            409,
            'O usuário tem vendas ou movimentos registrados.',
        );

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }

    public function create()
    {
        return view('users.create');
    }

    private function saveChanges(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->fill($data);
            $emailChanged = $user->isDirty('email');

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            if ($emailChanged || $user->isDirty('password')) {
                $user->setRememberToken(Str::random(60));
                $user->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))
                        ->table(config('session.table'))
                        ->where('user_id', $user->id)->delete();
                }
            }

            $user->save();
        });
    }
}

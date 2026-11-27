<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $user = $this->authenticate($request);

        if (! $user) {
            throw ValidationException::withMessages(['login' => 'Login ou senha incorretos.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function loginApi(Request $request)
    {
        $user = $this->authenticate($request);

        if (! $user) {
            return response()->json(['message' => 'Credenciais inválidas.'], 401);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Verifique o e-mail pelo navegador.'], 403);
        }

        return response()->json([
            'message' => 'Login realizado com sucesso',
            'access_token' => $user->createToken('auth_token')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    public function logoutApi(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function authenticate(Request $request): ?User
    {
        $request->merge(['login' => $request->input('login', $request->input('email'))]);
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $login = Str::lower(trim($credentials['login']));
        $query = User::query();

        if (str_contains($login, '@')) {
            $query->where('role', 'admin')->whereRaw('LOWER(email) = ?', [$login]);
        } else {
            $query->where('role', '!=', 'admin')->where('username', $login);
        }

        $user = $query->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return null;
        }

        return $user;
    }
}

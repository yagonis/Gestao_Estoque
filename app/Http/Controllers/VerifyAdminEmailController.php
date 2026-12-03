<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class VerifyAdminEmailController extends Controller
{
    public function notice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : response()->view('auth.verify-email')->header('Cache-Control', 'no-store');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->intended(route('dashboard'));
    }

    public function send(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        if (in_array(config('mail.default'), ['log', 'array'], true) || blank(config('mail.from.address'))) {
            throw ValidationException::withMessages([
                'email' => 'Nenhum e-mail foi enviado. Configure o envio SMTP no arquivo .env da instalação e reinicie o aplicativo.',
            ]);
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'Falha no envio. Confira a conexão e as configurações de e-mail da instalação.',
            ]);
        }

        return back()->with('success', 'Link de verificação enviado.');
    }
}

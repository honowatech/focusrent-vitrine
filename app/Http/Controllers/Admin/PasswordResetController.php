<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MailConfigurator;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    /** Même réponse que le compte existe ou non, pour ne pas révéler les adresses. */
    private const SENT = 'Si cette adresse correspond à un compte, un lien de réinitialisation vient d’y être envoyé. Il est valable 60 minutes.';

    public function request()
    {
        return response()
            ->view('admin.password.forgot')
            ->header('Cache-Control', 'no-store, private, max-age=0');
    }

    public function email(Request $request, MailConfigurator $mail)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            Password::broker()->sendResetLink($data, function (User $user, string $token) use ($mail) {
                $mail->sendPasswordReset($user, route('password.reset', [
                    'token' => $token,
                    'email' => $user->email,
                ]));
            });
        } catch (\Throwable $exception) {
            Log::error('Réinitialisation du mot de passe : envoi impossible', [
                'error' => $exception->getMessage(),
            ]);

            return redirect()->route('password.request')->withInput()->with(
                'error',
                'L’e-mail n’a pas pu être envoyé. Vérifiez les paramètres SMTP du back-office ou réessayez plus tard.'
            );
        }

        return redirect()->route('password.request')->withInput()->with('status', self::SENT);
    }

    public function edit(Request $request, string $token)
    {
        return response()
            ->view('admin.password.reset', [
                'token' => $token,
                'email' => (string) $request->query('email', ''),
            ])
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker()->reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('password.reset', [
                'token' => $data['token'],
                'email' => $data['email'],
            ])->withErrors([
                'email' => 'Ce lien de réinitialisation est invalide ou a expiré. Demandez-en un nouveau.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }
}

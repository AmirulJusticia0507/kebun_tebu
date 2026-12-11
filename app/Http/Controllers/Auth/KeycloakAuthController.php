<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Jumbojett\OpenIDConnectClient;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class KeycloakAuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login', [
            'keycloakConfigured' => filled(config('services.keycloak.issuer_url'))
                && filled(config('services.keycloak.backchannel_url'))
                && filled(config('services.keycloak.client_id')),
        ]);
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return $this->authenticateWithKeycloak($request, stepUp: false);
    }

    public function stepUp(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $request->session()->put('keycloak_step_up_user_id', $user->id);

        return $this->authenticateWithKeycloak($request, stepUp: true);
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $client = $this->client($request);

            if (! $client->authenticate()) {
                return redirect()->route('login');
            }

            $claims = $client->getVerifiedClaims();
            $subject = $claims->sub ?? null;
            $email = $claims->email ?? null;
            $emailVerified = $claims->email_verified ?? false;
            $stepUpUserId = $request->session()->pull('keycloak_step_up_user_id');

            abort_unless(
                is_string($subject)
                    && $subject !== ''
                    && is_string($email)
                    && filter_var($email, FILTER_VALIDATE_EMAIL)
                    && $emailVerified === true,
                403,
                'Keycloak harus mengirim email terverifikasi untuk akun ini.'
            );

            $user = User::query()->where('keycloak_sub', $subject)->first();

            if (! $user) {
                $user = User::query()->where('email', $email)->first();

                if ($stepUpUserId !== null && (! $user || (int) $stepUpUserId !== $user->id)) {
                    return redirect()->route('dashboard')->withErrors([
                        'keycloak' => 'Gunakan akun Keycloak yang sudah tertaut ke akun ini untuk mengonfirmasi.',
                    ]);
                }

                if ($user && $user->keycloak_sub && $user->keycloak_sub !== $subject) {
                    abort(403, 'Email ini sudah ditautkan ke akun Keycloak lain.');
                }

                if (! $user && User::withTrashed()->where('email', $email)->exists()) {
                    abort(403, 'Akun dengan email ini dinonaktifkan. Hubungi administrator.');
                }

                if (! $user) {
                    $name = $claims->name ?? $claims->preferred_username ?? $email;

                    $user = User::create([
                        'name' => is_string($name) && $name !== '' ? mb_substr($name, 0, 100) : $email,
                        'email' => $email,
                        'password' => Hash::make(bin2hex(random_bytes(32))),
                        'role' => 'field_officer',
                        'email_verified_at' => now(),
                    ]);

                    $user->assignRole('field_officer');
                }

                $user->forceFill(['keycloak_sub' => $subject])->save();
            }

            if ($stepUpUserId !== null && (int) $stepUpUserId !== $user->id) {
                return redirect()->route('login')->withErrors([
                    'keycloak' => 'Akun Keycloak yang diverifikasi berbeda dari akun yang sedang dibuka.',
                ]);
            }

            Auth::login($user, remember: false);
            $request->session()->regenerate();
            $request->session()->put('keycloak_id_token', Crypt::encryptString($client->getIdToken()));

            if ($stepUpUserId !== null) {
                $request->session()->passwordConfirmed();

                return redirect()->intended(route('account.security'));
            }

            return redirect()->intended(route('dashboard'));
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            Log::warning('Keycloak authentication failed.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route('login')->withErrors([
                'keycloak' => 'Login Keycloak gagal. Pastikan akun, email terverifikasi, dan pengaturan MFA sudah benar.',
            ]);
        }
    }

    private function authenticateWithKeycloak(Request $request, bool $stepUp): RedirectResponse
    {
        try {
            $client = $this->client($request);
            $client->addAuthParam([
                'prompt' => 'login',
                'max_age' => '0',
            ]);

            $client->authenticate();
        } catch (Throwable $exception) {
            Log::warning('Unable to start Keycloak authentication.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route('login')->withErrors([
                'keycloak' => 'Keycloak belum siap atau belum dikonfigurasi. Periksa Docker Compose dan variabel KEYCLOAK di .env.',
            ]);
        }

        return redirect()->route('login');
    }

    private function client(Request $request): OpenIDConnectClient
    {
        $issuer = rtrim((string) config('services.keycloak.issuer_url'), '/');
        $backchannel = rtrim((string) config('services.keycloak.backchannel_url'), '/');
        $clientId = (string) config('services.keycloak.client_id');

        abort_if($issuer === '' || $backchannel === '' || $clientId === '', 503, 'Keycloak belum dikonfigurasi.');

        $this->startOidcSession($request);

        $endpoints = $issuer.'/protocol/openid-connect';
        $backchannelEndpoints = $backchannel.'/protocol/openid-connect';

        $client = new OpenIDConnectClient($backchannel, $clientId, null, $issuer);
        $client->setRedirectURL(route('keycloak.callback', absolute: true));
        $client->setCodeChallengeMethod('S256');
        $client->addScope(['openid', 'profile', 'email']);
        $client->providerConfigParam([
            'authorization_endpoint' => $endpoints.'/auth',
            'token_endpoint' => $backchannelEndpoints.'/token',
            'jwks_uri' => $backchannelEndpoints.'/certs',
            'userinfo_endpoint' => $backchannelEndpoints.'/userinfo',
            'end_session_endpoint' => $endpoints.'/logout',
        ]);

        return $client;
    }

    private function startOidcSession(Request $request): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('kebuntebu_oidc');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (! session_start()) {
            abort(503, 'Sesi OIDC tidak dapat dimulai.');
        }
    }
}

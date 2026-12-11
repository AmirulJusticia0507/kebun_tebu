<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    public function destroy(Request $request): RedirectResponse
    {
        $idToken = null;

        try {
            $encryptedIdToken = $request->session()->pull('keycloak_id_token');
            $idToken = is_string($encryptedIdToken) ? Crypt::decryptString($encryptedIdToken) : null;
        } catch (Throwable $exception) {
            Log::notice('Unable to retrieve Keycloak logout token.', ['exception' => $exception::class]);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($idToken && $issuer = config('services.keycloak.issuer_url')) {
            $logoutUrl = rtrim($issuer, '/').'/protocol/openid-connect/logout';

            return redirect()->away($logoutUrl.'?'.http_build_query([
                'client_id' => config('services.keycloak.client_id'),
                'id_token_hint' => $idToken,
                'post_logout_redirect_uri' => url('/'),
            ]));
        }

        return redirect('/');
    }
}

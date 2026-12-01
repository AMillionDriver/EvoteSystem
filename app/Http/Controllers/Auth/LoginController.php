<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginStoreRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{
    public function index()
    {
        return view('pages.auth.login');
    }

    public function store(LoginStoreRequest $request)
    {
        if (config('services.turnstile.enabled') && ! $this->verifyTurnstile($request)) {
            return redirect()->back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['cf-turnstile-response' => __('auth_ui.turnstile_failed')]);
        }

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('app.dashboard'));
        }

        return redirect()->back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => __('auth_ui.invalid_credentials')]);
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Verify Cloudflare Turnstile token against siteverify API.
     */
    private function verifyTurnstile(Request $request): bool
    {
        $token = $request->input('cf-turnstile-response');
        $secret = config('services.turnstile.secret_key');

        if (empty($token) || empty($secret)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}

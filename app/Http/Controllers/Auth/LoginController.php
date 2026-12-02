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
        $request->attributes->set('attempted_email', (string) $request->input('email'));

        if (config('services.turnstile.enabled')) {
            if (! $this->verifyTurnstile($request)) {
                $request->attributes->set('security_category', 'security');
                $request->attributes->set('security_reason', 'Turnstile bot verification failed');
                $request->attributes->set('cf_status', 'Turnstile-Blocked');

                return redirect()->back()
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors(['cf-turnstile-response' => __('auth_ui.turnstile_failed')]);
            }

            $request->attributes->set('cf_status', 'Turnstile-Verified');
        }

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->attributes->set('security_category', 'auth');
            $request->attributes->set('security_reason', 'Login successful');

            return redirect()->intended(route('app.dashboard'));
        }

        $request->attributes->set('security_category', 'auth');
        $request->attributes->set('security_reason', 'Invalid credentials');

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

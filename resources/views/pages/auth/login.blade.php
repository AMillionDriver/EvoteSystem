@extends('layouts.auth')

@section('title', __('auth_ui.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="d-lg-none font-weight-bold text-primary">
            <i class="fas fa-vote-yea mr-1"></i> {{ __('auth_ui.brand_name') }}
        </span>
        <div class="btn-group btn-group-sm ml-auto" role="group" aria-label="Language switcher">
            <a href="{{ route('locale.switch', 'en') }}"
                class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">EN</a>
            <a href="{{ route('locale.switch', 'id') }}"
                class="btn {{ app()->getLocale() === 'id' ? 'btn-primary' : 'btn-outline-secondary' }}">ID</a>
        </div>
    </div>

    <div class="mb-4">
        <h1 class="h4 text-gray-900 font-weight-bold mb-1">{{ __('auth_ui.heading') }}</h1>
        <p class="small text-muted mb-0">{{ __('auth_ui.subheading') }}</p>
    </div>

    <form action="{{ route('login.store') }}" method="POST" class="user">
        @csrf
        <div class="form-group">
            <input type="email" class="form-control @error('email') is-invalid @enderror"
                placeholder="{{ __('auth_ui.email_placeholder') }}" name="email" value="{{ old('email') }}"
                autocomplete="email" required>

            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="form-group">
            <div class="input-group">
                <input type="password" id="passwordInput"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="{{ __('auth_ui.password_placeholder') }}" name="password"
                    autocomplete="current-password" required>
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword"
                        aria-label="{{ __('auth_ui.show_password') }}">
                        <i class="fas fa-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
                @error('password')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <div class="custom-control custom-checkbox small">
                <input type="checkbox" class="custom-control-input" id="rememberCheck" name="remember" value="1"
                    {{ old('remember') ? 'checked' : '' }}>
                <label class="custom-control-label" for="rememberCheck">{{ __('auth_ui.remember_me') }}</label>
            </div>
        </div>

        @if (config('services.turnstile.enabled'))
            <div class="form-group">
                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
                @error('cf-turnstile-response')
                    <span class="text-danger small d-block mt-1" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif

        <button class="btn btn-primary btn-block" type="submit">
            {{ __('auth_ui.submit') }}
        </button>
    </form>
@endsection

@push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('passwordInput');
            const icon = document.getElementById('togglePasswordIcon');

            if (!toggleBtn || !passwordInput || !icon) {
                return;
            }

            const showLabel = @json(__('auth_ui.show_password'));
            const hideLabel = @json(__('auth_ui.hide_password'));

            toggleBtn.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
                toggleBtn.setAttribute('aria-label', isHidden ? hideLabel : showLabel);
            });
        })();
    </script>
    @if (config('services.turnstile.enabled'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
@endpush

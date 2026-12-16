<x-guest-layout>
    <h5 class="mb-3 text-center fw-bold">Create Patient Account</h5>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input id="name" type="text" name="name" class="form-control" value="{{ old('name') }}"
                placeholder="John Doe" required autofocus>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}"
                placeholder="you@example.com" required>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="row g-2 mb-3">
            <div class="col-sm-6">
                <label for="password" class="form-label">Password</label>
                <input id="password" type="password" name="password" class="form-control" placeholder="••••••••" required>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div class="col-sm-6">
                <label for="password_confirmation" class="form-label">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control"
                    placeholder="••••••••" required>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Security Captcha</label>
            <div class="d-flex align-items-center gap-2 captcha">
                <span id="captcha-container">{!! captcha_img('default', ['alt' => 'Captcha']) !!}</span>
                <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" onclick="refreshCaptcha()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
            <input type="text" name="captcha" class="form-control mt-2" placeholder="Enter Captcha" required>
            @error('captcha')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="d-grid gap-2 mt-4">
            <button type="submit" class="btn btn-primary py-2">
                <i class="bi bi-person-plus-fill me-1"></i> Register
            </button>
            <a href="{{ route('login') }}" class="btn btn-light border text-muted">Already registered? Sign In</a>
        </div>
    </form>
    <script>
        function refreshCaptcha() {
            fetch('/refresh-captcha')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('captcha-container').innerHTML = data.captcha;
                });
        }
    </script>
</x-guest-layout>

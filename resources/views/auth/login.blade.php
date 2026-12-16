<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $appSettings->site_name ?? 'HMS Medicare — Login' }}</title>
    @if (!empty($appSettings->favicon))
        <link rel="icon" href="{{ asset($appSettings->favicon) }}">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
</head>

<body class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                <div class="card auth-card">
                    <div class="card-header auth-card-header text-center">
                        @if (!empty($appSettings->logo))
                            <img src="{{ asset($appSettings->logo) }}" alt="Logo"
                                class="mb-2 rounded-3 bg-white p-1" style="max-width: 64px; max-height: 64px; object-fit: contain;">
                        @else
                            <div class="auth-brand-badge"><i class="bi bi-heart-pulse-fill"></i></div>
                        @endif
                        <h4 class="mb-1">{{ $appSettings->site_name ?? 'HMS Medicare' }}</h4>
                        <p class="mb-0 small opacity-75">Sign in to access your clinical portal</p>
                    </div>
                    <div class="card-body p-4">
                        @if ($errors->any())
                            <div class="alert alert-danger small">
                                @foreach ($errors->all() as $error)
                                    <div><i class="bi bi-exclamation-circle me-1"></i>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" id="loginEmail" name="email" class="form-control" value="{{ old('email') }}"
                                        placeholder="you@hospital.com" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" id="loginPassword" name="password" class="form-control" placeholder="••••••••" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()" title="Show/Hide Password">
                                        <i class="bi bi-eye" id="passwordEye"></i>
                                    </button>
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
                                <input type="text" name="captcha" class="form-control mt-2" placeholder="Enter characters shown above" required>
                                @error('captcha')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                                    <label for="remember" class="form-check-label small">Remember me</label>
                                </div>
                                <a href="{{ route('register') }}" class="small fw-semibold text-primary">Create Patient Account</a>
                            </div>

                            <button class="btn btn-primary w-100 py-2">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                            </button>
                        </form>

                        <div class="demo-credentials mt-4 small">
                            <div class="fw-semibold text-muted mb-2">
                                <i class="bi bi-lightning-charge-fill text-warning"></i> Quick Demo Accounts (click to fill):
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <button type="button" class="btn btn-outline-primary demo-fill-btn" onclick="fillDemo('admin@hospital.com')">Admin</button>
                                <button type="button" class="btn btn-outline-info demo-fill-btn" onclick="fillDemo('doctor@hospital.com')">Doctor</button>
                                <button type="button" class="btn btn-outline-success demo-fill-btn" onclick="fillDemo('patient@hospital.com')">Patient</button>
                            </div>
                            <div class="text-muted" style="font-size: 0.76rem;">
                                <div><b>Admin:</b> admin@hospital.com / password</div>
                                <div><b>Doctor:</b> doctor@hospital.com / password</div>
                                <div><b>Patient:</b> patient@hospital.com / password</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function refreshCaptcha() {
            fetch('/refresh-captcha')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('captcha-container').innerHTML = data.captcha;
                });
        }

        function fillDemo(email) {
            document.getElementById('loginEmail').value = email;
            document.getElementById('loginPassword').value = 'password';
        }

        function togglePassword() {
            const input = document.getElementById('loginPassword');
            const eye = document.getElementById('passwordEye');
            if (input.type === 'password') {
                input.type = 'text';
                eye.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                eye.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>

</html>

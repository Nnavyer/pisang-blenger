<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover" />
    <title>Login - Pisang Blenger POS</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom-theme.css') }}">
</head>
<body>
    <div id="appCapsule" style="max-width: 480px; margin: 0 auto;">
        <div class="section mt-4 text-center">
            <h1 class="text-primary fw-bold">Pisang Blenger</h1>
            <h4>Sistem POS, Stok & HPP Outlet</h4>
        </div>

        <div class="section mb-5 p-2">
            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="card">
                    <div class="card-body pb-2">
                        @if($errors->any())
                            <div class="alert alert-danger mb-2">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <div class="form-group basic">
                            <div class="input-wrapper">
                                <label class="label" for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="contoh: owner@pisangblenger.com" required autofocus>
                            </div>
                        </div>

                        <div class="form-group basic">
                            <div class="input-wrapper">
                                <label class="label" for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                            </div>
                        </div>

                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk Sistem</button>
                </div>
            </form>

            <div class="card mt-3 bg-light">
                <div class="card-body small text-muted">
                    <strong>Akun Demo Sidang:</strong><br>
                    • Owner: <code>owner@pisangblenger.com</code> / <code>password123</code><br>
                    • Crew: <code>crew@pisangblenger.com</code> / <code>password123</code>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/js/lib/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
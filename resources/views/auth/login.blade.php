<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — WPPRMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #072a19;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: stretch;
        }
        h1, h2, h3, h4, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            letter-spacing: -0.02em;
        }
        .auth-shell {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        .auth-hero {
            flex: 1.08;
            background:
                radial-gradient(circle at 18% 20%, rgba(234, 179, 8, 0.16), transparent 45%),
                radial-gradient(circle at 82% 80%, rgba(34, 197, 94, 0.18), transparent 50%),
                linear-gradient(155deg, #0f4c2e 0%, #09321e 55%, #061e12 100%);
            color: #fff;
            padding: 3.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .auth-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 24px 24px;
            pointer-events: none;
        }
        .hero-inner {
            position: relative;
            z-index: 1;
            max-width: 510px;
        }
        .brand-mark {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            background: linear-gradient(135deg, #facc15 0%, #ca8a04 100%);
            color: #072a19;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.02rem;
            box-shadow: 0 8px 20px rgba(234, 179, 8, 0.3);
        }
        .feature-chip {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            backdrop-filter: blur(8px);
        }
        .auth-panel {
            flex: 0.92;
            background: #f4f7f6;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem;
        }
        .login-card {
            width: 100%;
            max-width: 450px;
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
            padding: 2.25rem;
        }
        .form-control {
            border-radius: 10px;
            padding: 0.62rem 0.85rem;
            border-color: #cbd5e1;
            font-size: 0.9rem;
        }
        .form-control:focus {
            border-color: #15803d;
            box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.14);
        }
        .input-group-text {
            border-radius: 10px 0 0 10px;
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #64748b;
        }
        .password-toggle-btn {
            border-radius: 0 10px 10px 0 !important;
            border-color: #cbd5e1;
            background: #f8fafc;
            color: #475569;
            padding-left: 0.85rem;
            padding-right: 0.85rem;
        }
        .password-toggle-btn:hover {
            background: #ecfdf5;
            color: #14532d;
            border-color: #86efac;
        }
        .btn-brand {
            background: linear-gradient(135deg, #14532d 0%, #0f4c2e 100%);
            border: none;
            color: #fff;
            border-radius: 10px;
            padding: 0.7rem 1rem;
            font-weight: 600;
            box-shadow: 0 6px 16px rgba(20, 83, 45, 0.24);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-brand:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(20, 83, 45, 0.32);
        }
        .demo-pill {
            cursor: pointer;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 10px;
            padding: 0.44rem 0.65rem;
            font-size: 0.75rem;
            text-align: left;
            transition: all 0.15s ease;
        }
        .demo-pill:hover {
            background: #ecfdf5;
            border-color: #86efac;
            color: #14532d;
        }
        @media (max-width: 991.98px) {
            .auth-hero { display: none; }
            .auth-panel {
                flex: 1;
                background: linear-gradient(155deg, #0f4c2e 0%, #072a19 100%);
            }
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <!-- Left Institutional Showcase Panel -->
    <section class="auth-hero">
        <div class="hero-inner d-flex align-items-center gap-3">
            <span class="brand-mark font-display">WP</span>
            <div>
                <div class="font-display fw-bold fs-5 lh-1">WPPRMS</div>
                <div class="text-white-50 small mt-1">Integrated Institutional Platform</div>
            </div>
        </div>

        <div class="hero-inner my-auto py-4">
            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: rgba(250, 204, 21, 0.16); color: #fde047; border: 1px solid rgba(250, 204, 21, 0.3); font-weight: 600;">
                <i class="bi bi-shield-check me-1"></i> Version 1 + Version 2 Unified Core
            </span>
            <h1 class="display-6 fw-bold mb-3" style="line-height: 1.18;">
                From Annual Planning to Property Accountability.
            </h1>
            <p class="text-white-50 mb-4" style="font-size: 0.95rem; line-height: 1.6;">
                One secure system connecting PPMP preparation, duplicate-free APP consolidation, procurement monitoring, IAR inspection, RIS/ICS/PAR issuance, and authorized disposal.
            </p>

            <div class="d-grid gap-2">
                <div class="feature-chip d-flex align-items-center gap-3">
                    <i class="bi bi-diagram-3-fill fs-5 text-warning"></i>
                    <div class="small">
                        <div class="fw-semibold text-white">5-Role RBAC &amp; Maker-Checker</div>
                        <div class="text-white-50" style="font-size: 0.78rem;">Role isolation, per-user overrides, and zero self-approval.</div>
                    </div>
                </div>
                <div class="feature-chip d-flex align-items-center gap-3">
                    <i class="bi bi-journal-check fs-5 text-warning"></i>
                    <div class="small">
                        <div class="fw-semibold text-white">COA-Ready Audit Traceability</div>
                        <div class="text-white-50" style="font-size: 0.78rem;">RA 12009, COA Circular 2022-004 (&#8369;50k threshold) &amp; JC 2024-1.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="hero-inner small text-white-50" style="font-size: 0.78rem;">
            Web-Based Procurement Plan, Request, Monitoring &amp; Property System
        </div>
    </section>

    <!-- Right Sign-In Form -->
    <section class="auth-panel">
        <div class="login-card">
            <div class="mb-4">
                <div class="d-flex d-lg-none align-items-center gap-2 mb-3">
                    <span class="brand-mark font-display" style="width: 38px; height: 38px; font-size: 0.9rem;">WP</span>
                    <span class="font-display fw-bold fs-5 text-dark">WPPRMS</span>
                </div>
                <h3 class="fw-bold text-dark mb-1" style="font-size: 1.45rem;">Welcome back</h3>
                <p class="text-muted small mb-0">Sign in with your institutional credentials to continue.</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success small d-flex align-items-center gap-2 py-2">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger small py-2">
                    @foreach ($errors->all() as $error)
                        <div><i class="bi bi-exclamation-circle me-1"></i> {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small text-dark">Institutional Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control" required autofocus placeholder="name@wpprms.local">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small text-dark">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" required placeholder="Enter your password">
                        <button type="button" class="btn password-toggle-btn" id="togglePassword" title="Show / hide password" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check mb-0">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label small text-muted" for="remember">Keep me signed in</label>
                    </div>
                    <span class="small text-muted"><i class="bi bi-shield-lock me-1"></i>RBAC Protected</span>
                </div>

                <button type="submit" class="btn btn-brand w-100">
                    Sign In <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            @if (app()->isLocal())
                <hr class="my-4">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-dark" style="font-size: 0.78rem;">Quick Demo Login</span>
                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">Pass: password123</span>
                    </div>
                    <div class="row g-2">
                        @foreach ([
                            ['1. System Admin', 'admin@wpprms.local', 'bi-shield-lock'],
                            ['2. End-User', 'enduser@wpprms.local', 'bi-person'],
                            ['3. Procurement / BAC', 'procurement@wpprms.local', 'bi-briefcase'],
                            ['4. Supply Custodian', 'custodian@wpprms.local', 'bi-box-seam'],
                            ['5. Approving Authority', 'approver@wpprms.local', 'bi-check2-circle'],
                        ] as [$label, $demoEmail, $icon])
                            <div class="{{ $loop->last ? 'col-12' : 'col-6' }}">
                                <button type="button" class="demo-pill w-100" data-demo-email="{{ $demoEmail }}">
                                    <div class="fw-semibold text-dark"><i class="bi {{ $icon }} me-1 text-success"></i>{{ $label }}</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.68rem;">{{ $demoEmail }}</div>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>

<script>
    document.getElementById('togglePassword')?.addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = this.querySelector('i');
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
    });

    document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('email').value = this.dataset.demoEmail;
            document.getElementById('password').value = 'password123';
            document.getElementById('email').focus();
        });
    });
</script>
</body>
</html>

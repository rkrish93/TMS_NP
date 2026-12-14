<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | NPC-TMIS — Northern Provincial Council</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Cinzel:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --npc-navy-deep: #071828;
            --npc-navy: #0e2942;
            --npc-navy-hover: #153a5c;
            --npc-gold: #c69214;
            --npc-gold-light: #eab949;
            --npc-border: #dbe3ec;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
            background:
                radial-gradient(circle at 20% 20%, rgba(28, 78, 128, 0.45) 0%, transparent 45%),
                radial-gradient(circle at 80% 80%, rgba(198, 146, 20, 0.14) 0%, transparent 42%),
                linear-gradient(145deg, #061523 0%, #0d2740 55%, #07192a 100%);
            color: #1e293b;
        }

        .login-wrapper {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.08);
        }

        /* Official Navy Header */
        .login-header {
            background: linear-gradient(160deg, #113252 0%, var(--npc-navy-deep) 100%);
            color: #ffffff;
            padding: 2rem 1.75rem 1.65rem;
            text-align: center;
            border-bottom: 3px solid var(--npc-gold);
            position: relative;
        }

        .emblem-circle {
            width: 56px;
            height: 56px;
            margin: 0 auto 0.9rem;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--npc-gold-light) 0%, #9b6f09 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.65rem;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(198, 146, 20, 0.38);
        }

        .trilingual-line {
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            color: var(--npc-gold-light);
            font-weight: 600;
            margin-bottom: 0.35rem;
        }

        .portal-title {
            font-family: 'Cinzel', serif;
            font-size: 1.12rem;
            font-weight: 700;
            letter-spacing: 0.8px;
            margin: 0 0 0.25rem;
            color: #ffffff;
        }

        .portal-subtitle {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.78);
            margin: 0;
            font-weight: 420;
            letter-spacing: 0.5px;
        }

        /* Form Body */
        .login-body {
            padding: 2rem 2rem 1.85rem;
        }

        .signin-heading {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.2rem;
        }

        .signin-sub {
            font-size: 0.82rem;
            color: #64748b;
            margin-bottom: 1.45rem;
        }

        .form-label-clean {
            font-size: 0.74rem;
            font-weight: 600;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 0.4rem;
        }

        .input-group-clean .input-group-text {
            background: #f8fafc;
            border: 1px solid var(--npc-border);
            border-right: none;
            color: #64748b;
            padding-left: 0.85rem;
            padding-right: 0.7rem;
            border-radius: 10px 0 0 10px;
        }

        .input-group-clean .form-control {
            border: 1px solid var(--npc-border);
            border-left: none;
            padding: 0.65rem 0.85rem 0.65rem 0.25rem;
            font-size: 0.9rem;
            color: #0f172a;
            background: #ffffff;
        }

        .input-group-clean .form-control:focus {
            box-shadow: none;
            border-color: var(--npc-navy);
        }

        .input-group-clean:focus-within .input-group-text,
        .input-group-clean:focus-within .form-control,
        .input-group-clean:focus-within .pw-toggle {
            border-color: var(--npc-navy);
        }

        .input-group-clean:focus-within {
            border-radius: 10px;
            box-shadow: 0 0 0 3px rgba(14, 41, 66, 0.12);
        }

        .input-group-clean .form-control.email-input {
            border-radius: 0 10px 10px 0;
        }

        .pw-toggle {
            background: #ffffff;
            border: 1px solid var(--npc-border);
            border-left: none;
            color: #64748b;
            border-radius: 0 10px 10px 0;
            padding: 0 0.85rem;
        }

        .pw-toggle:hover {
            color: var(--npc-navy);
            background: #f8fafc;
        }

        /* Hide Edge/IE native password reveal icon so only one eye toggle appears */
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--npc-navy) 0%, var(--npc-navy-hover) 100%);
            border: none;
            color: #ffffff;
            font-weight: 600;
            font-size: 0.92rem;
            padding: 0.72rem 1rem;
            border-radius: 10px;
            letter-spacing: 0.2px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            box-shadow: 0 8px 20px rgba(14, 41, 66, 0.24);
        }

        .btn-login:hover,
        .btn-login:focus {
            background: linear-gradient(135deg, #0b2136 0%, var(--npc-navy) 100%);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(14, 41, 66, 0.34);
        }

        .login-footer {
            text-align: center;
            margin-top: 1.25rem;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.62);
        }

        .login-footer strong {
            color: rgba(255, 255, 255, 0.85);
            font-weight: 500;
        }

        @media (max-width: 480px) {
            .login-body {
                padding: 1.5rem 1.35rem;
            }
        }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <div class="emblem-circle">
                    <i class="bi bi-bank2"></i>
                </div>
                <h1 class="portal-title">NPC-TMIS</h1>
                <div class="trilingual-line"> NORTHERN PROVINCIAL COUNCIL</div>
                <p class="portal-subtitle">Treasury Management Information System</p>
            </div>

            <!-- Body -->
            <div class="login-body">
                <div class="signin-heading">Sign In</div>
                <div class="signin-sub">Enter your official credentials to access the portal.</div>

                @if($errors->any())
                    <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0" role="alert" style="font-size: 0.82rem; border-radius: 10px;">
                        <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0" role="alert" style="font-size: 0.82rem; border-radius: 10px;">
                        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                @if(session('status'))
                    <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0" role="alert" style="font-size: 0.82rem; border-radius: 10px;">
                        <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                        <div>{{ session('status') }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" id="loginForm" autocomplete="on">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label form-label-clean">Official Email</label>
                        <div class="input-group input-group-clean">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control email-input"
                                   placeholder="officer@npc.gov.lk"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus
                                   autocomplete="username">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label form-label-clean">Password</label>
                        <div class="input-group input-group-clean">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Enter your password"
                                   required
                                   autocomplete="current-password">
                            <button type="button" class="btn pw-toggle" id="togglePasswordBtn" aria-label="Show or hide password">
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check mb-0">
                            <input type="checkbox" name="remember" class="form-check-input" id="rememberMe" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label text-muted" for="rememberMe" style="font-size: 0.82rem;">
                                Remember me
                            </label>
                        </div>
                        <span class="text-muted" style="font-size: 0.74rem;">
                            <i class="bi bi-shield-lock-fill text-success me-1"></i>Secure Portal
                        </span>
                    </div>

                    <button type="submit" class="btn btn-login w-100 d-flex align-items-center justify-content-center gap-2" id="loginSubmitBtn">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Sign In</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="login-footer">
            <strong>Northern Provincial Council</strong> &bull; Provincial Treasury &copy; {{ date('Y') }}
        </div>
    </div>

    <script>
        document.getElementById('togglePasswordBtn')?.addEventListener('click', function () {
            const pwInput = document.getElementById('password');
            const icon = document.getElementById('togglePasswordIcon');
            if (!pwInput || !icon) return;

            const isHidden = pwInput.type === 'password';
            pwInput.type = isHidden ? 'text' : 'password';
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });

        document.getElementById('loginForm')?.addEventListener('submit', function () {
            const btn = document.getElementById('loginSubmitBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Signing In...</span>';
            }
        });
    </script>

</body>
</html>

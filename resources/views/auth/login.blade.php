<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Portal Login | Northern Provincial Council - TMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Cinzel:wght@600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #091c2e 0%, #102d4a 50%, #081827 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            max-width: 460px;
            width: 100%;
        }

        .login-header {
            background: #0e2942;
            color: #ffffff;
            padding: 2rem 1.75rem 1.75rem;
            text-align: center;
            border-bottom: 3px solid #c69214;
        }

        .emblem-icon {
            width: 58px;
            height: 58px;
            background: linear-gradient(135deg, #c69214 0%, #8a6507 100%);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #ffffff;
            margin-bottom: 0.85rem;
            box-shadow: 0 4px 15px rgba(198, 146, 20, 0.4);
        }

        .brand-title {
            font-family: 'Cinzel', serif;
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 0.2rem;
        }

        .brand-subtitle {
            font-size: 0.75rem;
            color: #e8b84b;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            font-weight: 600;
        }

        .role-badge-btn {
            font-size: 0.78rem;
            padding: 0.45rem 0.65rem;
            border-radius: 8px;
            text-align: left;
            transition: all 0.2s ease;
        }

        .role-badge-btn:hover {
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <div class="emblem-icon">
                <i class="bi bi-bank2"></i>
            </div>
            <div class="brand-title">NORTHERN PROVINCIAL COUNCIL</div>
            <div class="brand-subtitle">Treasury Management System (NPC-TMS)</div>
            <div class="text-white text-opacity-75 mt-1" style="font-size: 0.75rem;">
                Official Secure Sign-In Portal
            </div>
        </div>

        <div class="p-4">
            @if($errors->any())
                <div class="alert alert-danger py-2 px-3 mb-3 border-0 shadow-sm" style="font-size: 0.82rem;">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold text-muted" style="font-size: 0.8rem;">GOVERNMENT EMAIL</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="officer@npc.gov.lk" value="{{ old('email', 'admin@npc.gov.lk') }}" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-muted" style="font-size: 0.8rem;">PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" value="password123" required>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="remember" class="form-check-input" id="rememberMe" checked>
                    <label class="form-check-label text-muted" for="rememberMe" style="font-size: 0.82rem;">Remember this government terminal</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" style="background-color: #0e2942; border-color: #0e2942;">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Authorize & Sign In
                </button>
            </form>

            <div class="mt-4 pt-3 border-top">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold text-muted" style="font-size: 0.75rem; text-transform: uppercase;">
                        <i class="bi bi-shield-check text-primary me-1"></i> One-Click Demo Access
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">Spatie RBAC</span>
                </div>

                <div class="d-grid gap-2">
                    <a href="{{ route('quick-login', 'admin') }}" class="btn btn-outline-primary role-badge-btn d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold"><i class="bi bi-shield-lock-fill text-danger me-1"></i>Super Administrator / Treasury Admin</div>
                            <small class="text-muted">K. Sivalingam (admin@npc.gov.lk)</small>
                        </div>
                        <i class="bi bi-arrow-right-circle text-primary fs-5"></i>
                    </a>

                    <a href="{{ route('quick-login', 'approver') }}" class="btn btn-outline-success role-badge-btn d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold">Chief Accounting Officer (Approver)</div>
                            <small class="text-muted">S. Thirukumaran (Approval authority)</small>
                        </div>
                        <i class="bi bi-arrow-right-circle text-success fs-5"></i>
                    </a>

                    <a href="{{ route('quick-login', 'officer') }}" class="btn btn-outline-warning text-dark role-badge-btn d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold">Senior Budget Officer</div>
                            <small class="text-muted">V. Ramanathan (Prepares Allocations)</small>
                        </div>
                        <i class="bi bi-arrow-right-circle text-warning fs-5"></i>
                    </a>

                    <a href="{{ route('quick-login', 'institution') }}" class="btn btn-outline-danger role-badge-btn d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold">Institution User (RDHS Jaffna)</div>
                            <small class="text-muted">Dr. A. Ketheswaran (Scoped strictly to Jaffna)</small>
                        </div>
                        <i class="bi bi-arrow-right-circle text-danger fs-5"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>


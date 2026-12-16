<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Northern Provincial Council - Treasury Management System</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Cinzel:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --npc-primary: #0e2942;
            --npc-primary-dark: #071726;
            --npc-primary-light: #163e63;
            --npc-accent: #c69214;
            --npc-accent-light: #e8b84b;
            --npc-gold: #d4af37;
            --npc-bg: #f4f6f9;
            --npc-card-bg: #ffffff;
            --npc-sidebar-width: 275px;
            --npc-text-dark: #1e293b;
            --npc-text-muted: #64748b;
            --npc-border: #e2e8f0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--npc-bg);
            color: var(--npc-text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Sidebar Styling */
        #sidebar-wrapper {
            width: var(--npc-sidebar-width);
            background: linear-gradient(180deg, var(--npc-primary) 0%, var(--npc-primary-dark) 100%);
            color: #ffffff;
            height: 100vh;
            max-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1020;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar-brand {
            padding: 1.25rem 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.15);
            flex-shrink: 0;
        }

        .sidebar-brand .emblem-badge {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--npc-accent) 0%, #8a6507 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-weight: 800;
            font-size: 1.25rem;
            box-shadow: 0 4px 10px rgba(198, 146, 20, 0.35);
        }

        .sidebar-brand .brand-text h6 {
            font-family: 'Cinzel', serif;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
            color: #ffffff;
            margin: 0;
            font-weight: 700;
        }

        .sidebar-brand .brand-subtext {
            font-size: 0.72rem;
            color: var(--npc-accent-light);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .sidebar-nav {
            padding: 1rem 0;
            flex: 1 1 auto;
            overflow-y: auto;
            min-height: 0;
        }

        .sidebar-nav .nav-section-title {
            padding: 0.5rem 1.5rem 0.25rem;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #94a3b8;
            font-weight: 700;
        }

        .sidebar-nav .nav-link {
            color: #cbd5e1;
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            font-size: 0.88rem;
            font-weight: 500;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.15rem;
            color: #94a3b8;
            transition: all 0.2s ease;
        }

        .sidebar-nav .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
            border-left-color: var(--npc-accent-light);
        }

        .sidebar-nav .nav-link:hover i {
            color: var(--npc-accent-light);
        }

        .sidebar-nav .nav-link.active {
            color: #ffffff;
            background: linear-gradient(90deg, rgba(198, 146, 20, 0.25) 0%, rgba(198, 146, 20, 0.05) 100%);
            border-left-color: var(--npc-accent);
            font-weight: 600;
        }

        .sidebar-nav .nav-link.active i {
            color: var(--npc-accent);
        }

        .sidebar-user {
            padding: 1rem 1.25rem;
            background: rgba(0, 0, 0, 0.35);
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            flex-shrink: 0;
        }

        /* Page Content Wrapper */
        #page-content-wrapper {
            margin-left: var(--npc-sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            width: calc(100% - var(--npc-sidebar-width));
            transition: all 0.3s ease;
        }

        /* Top Header Navbar */
        .top-navbar {
            background: #ffffff;
            border-bottom: 1px solid var(--npc-border);
            padding: 0.75rem 1.75rem;
            position: sticky;
            top: 0;
            z-index: 1010;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
        }

        /* Government Style Main Header Banner */
        .gov-banner {
            background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%);
            color: #ffffff;
            padding: 1.25rem 1.75rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(14, 41, 66, 0.12);
            position: relative;
            overflow: hidden;
        }

        .gov-banner::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 30%;
            background: radial-gradient(circle at right, rgba(198, 146, 20, 0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        /* Cards & Metric Badges */
        .gov-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid var(--npc-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .gov-card:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
        }

        .kpi-card {
            border-top: 4px solid var(--npc-primary);
            position: relative;
            overflow: hidden;
        }

        .kpi-card.kpi-budget { border-top-color: #0284c7; }
        .kpi-card.kpi-supplementary { border-top-color: #7c3aed; }
        .kpi-card.kpi-revised { border-top-color: #059669; }
        .kpi-card.kpi-distributed { border-top-color: #d97706; }
        .kpi-card.kpi-remaining { border-top-color: #dc2626; }

        .kpi-card .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .kpi-card .kpi-label {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--npc-text-muted);
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .kpi-card .kpi-value {
            font-size: 1.55rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .kpi-card .kpi-currency {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--npc-accent);
            margin-right: 4px;
        }

        /* Table Styling */
        .gov-table thead th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 700;
            padding: 0.75rem 1rem;
            border-bottom: 2px solid var(--npc-border);
        }

        .gov-table tbody td {
            padding: 0.85rem 1rem;
            font-size: 0.85rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .gov-table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Status Badges */
        .badge-approved {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            font-weight: 600;
        }

        .badge-pending {
            background-color: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
            font-weight: 600;
        }

        .badge-rejected {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            font-weight: 600;
        }

        .badge-draft {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            font-weight: 600;
        }

        /* Filter Panel */
        .filter-panel {
            background: #ffffff;
            border: 1px solid var(--npc-border);
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        /* Quick Switcher */
        .role-switcher-btn {
            font-size: 0.75rem;
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
        }

        /* Pagination Component Styling */
        .pagination {
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .pagination .page-item .page-link {
            color: var(--npc-primary);
            border: 1px solid var(--npc-border);
            border-radius: 6px;
            padding: 0.35rem 0.75rem;
            font-size: 0.82rem;
            font-weight: 500;
            transition: all 0.15s ease-in-out;
            box-shadow: none;
        }

        .pagination .page-item .page-link:hover {
            background-color: #f1f5f9;
            color: var(--npc-primary-light);
            border-color: #cbd5e1;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--npc-primary);
            border-color: var(--npc-primary);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(14, 41, 66, 0.2);
        }

        .pagination .page-item.disabled .page-link {
            color: #94a3b8;
            background-color: #f8fafc;
            border-color: var(--npc-border);
        }

        /* Footer */
        .gov-footer {
            margin-top: auto;
            background: #ffffff;
            border-top: 1px solid var(--npc-border);
            padding: 1.25rem;
            font-size: 0.8rem;
            color: var(--npc-text-muted);
        }

        @media (max-width: 991.98px) {
            #sidebar-wrapper {
                margin-left: calc(-1 * var(--npc-sidebar-width));
            }
            #sidebar-wrapper.show {
                margin-left: 0;
            }
            #page-content-wrapper {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Sidebar Navigation -->
    <aside id="sidebar-wrapper">
        <!-- Brand Header -->
        <div class="sidebar-brand d-flex align-items-center gap-3">
            <div class="emblem-badge">
                <i class="bi bi-bank2"></i>
            </div>
            <div class="brand-text">
                <h6>NPC-TMIS</h6>
                <div class="brand-subtext">Northern Province</div>
            </div>
        </div>

        <!-- Navigation Links -->
        @php
            $authUser = Auth::user();
            $canSeeBudgetMenu = $authUser && (
                $authUser->canAccessMenu('view-budget-votes') ||
                $authUser->canAccessMenu('manage-budget-classifications') ||
                $authUser->canAccessMenu('view-grant-allocations') ||
                $authUser->canAccessMenu('view-budget-allocations') ||
                $authUser->canAccessMenu('view-supplementary-allocations') ||
                $authUser->canAccessMenu('view-allocation-distributions') ||
                $authUser->canAccessMenu('view-allocation-revisions')
            );
            $canSeeTodMenu = $authUser && (
                $authUser->canAccessMenu('view-tod-imprests') ||
                $authUser->canAccessMenu('manage-tod-imprest-types')
            );
            $canSeeImprestMenu = $authUser && (
                $authUser->canAccessMenu('view-imprest') ||
                $authUser->canRequestImprest()
            );
            $canSeeSettingsMenu = $authUser && (
                $authUser->canAccessMenu('manage-imprest-type-settings')
            );
            $canSeeGovMenu = $authUser && (
                $authUser->canAccessMenu('view-institutions') ||
                $authUser->canAccessMenu('view-users') ||
                $authUser->isSuperAdmin() ||
                $authUser->canAccessMenu('view-approval-workflow') ||
                $authUser->canAccessMenu('view-audit-logs')
            );
        @endphp
        <nav class="sidebar-nav">
            @if($authUser && $authUser->canAccessMenu('view-dashboard'))
                <div class="nav-section-title">Core Treasury</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') || request()->is('/') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            @endif

            @if($canSeeBudgetMenu)
                <div class="nav-section-title">Budget Management</div>
                @if($authUser->canAccessMenu('view-budget-votes'))
                    <a href="{{ route('budget-votes.index') }}" class="nav-link {{ request()->routeIs('budget-votes.*') ? 'active' : '' }}">
                        <i class="bi bi-journal-bookmark"></i>
                        <span>Votes & Allocations</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('manage-budget-classifications'))
                    <a href="{{ route('budget-classifications.index') }}" class="nav-link {{ request()->routeIs('budget-classifications.*') || request()->routeIs('sub-projects.*') ? 'active' : '' }}">
                        <i class="bi bi-diagram-3"></i>
                        <span>Vote Classifications</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-grant-allocations'))
                    <a href="{{ route('grant-allocations.index') }}" class="nav-link {{ request()->routeIs('grant-allocations.*') ? 'active' : '' }}">
                        <i class="bi bi-wallet2"></i>
                        <span>Grant Allocations (Start of FY)</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-budget-allocations'))
                    <a href="{{ route('budget-allocations.index') }}" class="nav-link {{ request()->routeIs('budget-allocations.*') ? 'active' : '' }}">
                        <i class="bi bi-calendar-check"></i>
                        <span>Annual Vote Allocations</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-supplementary-allocations'))
                    <a href="{{ route('supplementary-allocations.index') }}" class="nav-link {{ request()->routeIs('supplementary-allocations.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-plus"></i>
                        <span>Supplementary Allocations</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-allocation-distributions'))
                    <a href="{{ route('allocation-distributions.index') }}" class="nav-link {{ request()->routeIs('allocation-distributions.*') ? 'active' : '' }}">
                        <i class="bi bi-diagram-3"></i>
                        <span>Allocation Distributions</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-allocation-revisions'))
                    <a href="{{ route('allocation-revisions.index') }}" class="nav-link {{ request()->routeIs('allocation-revisions.*') ? 'active' : '' }}">
                        <i class="bi bi-pencil-square"></i>
                        <span>Allocation Revisions</span>
                    </a>
                @endif
            @endif

            @if($canSeeTodMenu)
                <div class="nav-section-title">TOD Management</div>
                @if($authUser->canAccessMenu('view-tod-imprests'))
                    <a href="{{ route('tod-imprests.index') }}" class="nav-link {{ request()->routeIs('tod-imprests.*') ? 'active' : '' }}">
                        <i class="bi bi-bank2"></i>
                        <span>Received Imprest from TOD</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('manage-tod-imprest-types'))
                    <a href="{{ route('tod-imprest-types.index') }}" class="nav-link {{ request()->routeIs('tod-imprest-types.*') ? 'active' : '' }}">
                        <i class="bi bi-diagram-3"></i>
                        <span>TOD Imprest Types</span>
                    </a>
                @endif
            @endif

            @if($canSeeImprestMenu)
                <div class="nav-section-title">Imprest Management</div>
                @if($authUser->canAccessMenu('view-imprest'))
                    <a href="{{ route('imprests.index') }}" class="nav-link {{ request()->routeIs('imprests.index', 'imprests.show', 'imprests.voucher') ? 'active' : '' }}">
                        <i class="bi bi-cash-stack"></i>
                        <span>Institution Imprests</span>
                    </a>
                @endif
                @if($authUser->canRequestImprest())
                    <a href="{{ route('imprests.create') }}" class="nav-link {{ request()->routeIs('imprests.create') ? 'active' : '' }}">
                        <i class="bi bi-plus-circle"></i>
                        <span>Request Imprest</span>
                    </a>
                @endif
                @if(!$authUser->isCentralTreasury() && $authUser->canAccessMenu('view-imprest'))
                    <a href="{{ route('imprests.received') }}" class="nav-link {{ request()->routeIs('imprests.received') ? 'active' : '' }}">
                        <i class="bi bi-wallet2"></i>
                        <span>Received Imprests</span>
                    </a>
                @endif
                @if($authUser->isCentralTreasury() && $authUser->canAccessMenu('view-imprest'))
                    <a href="{{ route('imprests.ready-to-release') }}" class="nav-link {{ request()->routeIs('imprests.ready-to-release') ? 'active' : '' }}">
                        <i class="bi bi-send-check"></i>
                        <span>Ready to Release</span>
                    </a>
                @endif
            @endif

            @if($canSeeSettingsMenu)
                <div class="nav-section-title">Settings</div>
                @if($authUser->canAccessMenu('manage-imprest-type-settings'))
                    <a href="{{ route('settings.imprest-types.index') }}" class="nav-link {{ request()->routeIs('settings.imprest-types.*') ? 'active' : '' }}">
                        <i class="bi bi-sliders"></i>
                        <span>Imprest Types</span>
                    </a>
                @endif
            @endif

            @if($canSeeGovMenu)
                <div class="nav-section-title">Governance &amp; Master Data</div>
                @if($authUser->canAccessMenu('view-institutions'))
                    <a href="{{ route('institutions.index') }}" class="nav-link {{ request()->routeIs('institutions.*') ? 'active' : '' }}">
                        <i class="bi bi-buildings"></i>
                        <span>Provincial Institutions</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-users'))
                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i class="bi bi-people-fill"></i>
                        <span>User Management</span>
                    </a>
                @endif
                @if($authUser->isSuperAdmin())
                    <a href="{{ route('roles-permissions.index') }}" class="nav-link {{ request()->routeIs('roles-permissions.*', 'roles.*', 'permissions.*') ? 'active' : '' }}">
                        <i class="bi bi-shield-lock-fill"></i>
                        <span>Roles &amp; Permissions</span>
                        <span class="badge bg-danger ms-auto" style="font-size: 0.62rem; padding: 2px 6px;">Super Admin</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-approval-workflow'))
                    <a href="{{ route('dashboard') }}#approvals-section" class="nav-link">
                        <i class="bi bi-shield-check"></i>
                        <span>Approval Workflow</span>
                    </a>
                @endif
                @if($authUser->canAccessMenu('view-audit-logs'))
                    <a href="{{ route('dashboard') }}#recent-activities-section" class="nav-link">
                        <i class="bi bi-clock-history"></i>
                        <span>Audit &amp; Activity Trail</span>
                    </a>
                @endif
            @endif

            <div class="nav-section-title">Session &amp; Security</div>
            <form action="{{ route('logout') }}" method="POST" class="w-100">
                @csrf
                <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start text-danger py-2" style="cursor: pointer;">
                    <i class="bi bi-box-arrow-right text-danger"></i>
                    <span class="text-white">Sign Out</span>
                </button>
            </form>
        </nav>

        <!-- Sidebar User Footer -->
        <div class="sidebar-user">
            @auth
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px; font-size: 0.9rem;">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div class="overflow-hidden" style="line-height: 1.2;">
                        <div class="text-white fw-semibold text-truncate" style="font-size: 0.85rem;">{{ Auth::user()->name }}</div>
                        <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">
                            {{ Auth::user()->roles->first()->name ?? 'Government User' }}
                        </span>
                    </div>
                </div>
                @if(Auth::user()->institution)
                    <div class="text-muted text-truncate mb-2" style="font-size: 0.72rem;">
                        <i class="bi bi-geo-alt-fill text-warning me-1"></i>{{ Auth::user()->institution->name }}
                    </div>
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-danger w-100 d-flex align-items-center justify-content-center gap-2 shadow-sm fw-semibold" style="font-size: 0.8rem; padding: 0.45rem;">
                        <i class="bi bi-box-arrow-right"></i> Sign Out
                    </button>
                </form>
            @endauth
        </div>
    </aside>

    <!-- Page Content Wrapper -->
    <div id="page-content-wrapper">
        <!-- Top Navbar -->
        <header class="top-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-md-flex align-items-center gap-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-semibold">
                        <i class="bi bi-shield-lock me-1"></i> NPC - Treasury Management Information System
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary px-3 py-2">
                        Official Government Portal
                    </span>
                </div>
            </div>

            <!-- Right Controls: Role Switcher Demo, Quick Actions, Profile -->
            <div class="d-flex align-items-center gap-3">
                <!-- Role Switcher Dropdown (for testing roles easily) -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-primary dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem;">
                        <i class="bi bi-person-gear"></i> Imprest Workflow Roles
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.82rem; min-width: 280px;">
                        <li><h6 class="dropdown-header">Imprest 4-Step Actors</h6></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ route('quick-login', 'institute-user') }}">
                                <span><i class="bi bi-person text-danger me-2"></i>1. Institute User</span>
                                <small class="text-muted">(Request)</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ route('quick-login', 'institute-admin') }}">
                                <span><i class="bi bi-building-check text-warning me-2"></i>2. Institute Admin</span>
                                <small class="text-muted">(Certify)</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ route('quick-login', 'treasury-user') }}">
                                <span><i class="bi bi-calculator text-info me-2"></i>3. Treasury User</span>
                                <small class="text-muted">(Check)</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ route('quick-login', 'treasury-admin') }}">
                                <span><i class="bi bi-shield-check text-success me-2"></i>4. Treasury Admin</span>
                                <small class="text-muted">(Issue)</small>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('quick-login', 'approver') }}"><i class="bi bi-patch-check text-secondary me-2"></i>Chief Accounting Officer</a></li>
                    </ul>
                </div>

                <!-- Create Actions -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-primary dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem;">
                        <i class="bi bi-plus-circle"></i> New Entry
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.82rem;">
                        @if($authUser && $authUser->canAccessMenu('view-tod-imprests'))
                            <li><a class="dropdown-item" href="{{ route('tod-imprests.create') }}"><i class="bi bi-bank2 me-2 text-primary"></i><strong>Received Imprest from TOD</strong></a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-tod-imprest-types'))
                            <li><a class="dropdown-item" href="{{ route('tod-imprest-types.create') }}"><i class="bi bi-tag-fill me-2 text-primary"></i>New TOD Imprest Type</a></li>
                        @endif
                        @if($authUser && $authUser->canRequestImprest())
                            <li><a class="dropdown-item" href="{{ route('imprests.create') }}"><i class="bi bi-cash-coin me-2 text-warning"></i><strong>Institution Imprest Request</strong></a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-imprest-type-settings'))
                            <li><a class="dropdown-item" href="{{ route('settings.imprest-types.index') }}"><i class="bi bi-sliders me-2 text-primary"></i>Imprest Types Settings</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        @if($authUser && $authUser->canAccessMenu('view-budget-votes'))
                            <li><a class="dropdown-item" href="{{ route('budget-votes.index') }}"><i class="bi bi-journal-bookmark me-2 text-primary"></i>Provincial Budget Votes</a></li>
                        @endif
                        @if($authUser && ($authUser->isSuperAdmin() || $authUser->isTreasuryUser()))
                            <li><a class="dropdown-item" href="{{ route('budget-votes.import') }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Budget Allocations</a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-budget-classifications'))
                            <li><a class="dropdown-item" href="{{ route('budget-classifications.index') }}"><i class="bi bi-diagram-3 me-2 text-info"></i>Budget Classifications</a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('view-grant-allocations'))
                            <li><a class="dropdown-item" href="{{ route('grant-allocations.create') }}"><i class="bi bi-wallet2 me-2 text-primary"></i><strong>Provincial Grant Allocation (Start of FY)</strong></a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-budget-allocations'))
                            <li><a class="dropdown-item" href="{{ route('budget-allocations.create') }}"><i class="bi bi-calendar-plus me-2 text-primary"></i>Annual Vote Budget Allocation</a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-supplementary-allocations'))
                            <li><a class="dropdown-item" href="{{ route('supplementary-allocations.create') }}"><i class="bi bi-file-earmark-plus me-2 text-success"></i>Supplementary Allocation</a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-allocation-distributions'))
                            <li><a class="dropdown-item" href="{{ route('allocation-distributions.create') }}"><i class="bi bi-diagram-3 me-2 text-info"></i>Allocation Distribution</a></li>
                        @endif
                        @if($authUser && $authUser->canAccessMenu('manage-allocation-revisions'))
                            <li><a class="dropdown-item" href="{{ route('allocation-revisions.create') }}"><i class="bi bi-pencil-square me-2 text-secondary"></i>Allocation Revision</a></li>
                        @endif
                        @if($authUser && ($authUser->isSuperAdmin() || $authUser->isTreasuryAdmin()))
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('institutions.create') }}"><i class="bi bi-building-add me-2 text-danger"></i>Register Institution</a></li>
                        @endif
                        @can('create', App\Models\User::class)
                            <li><a class="dropdown-item" href="{{ route('users.create') }}"><i class="bi bi-person-plus-fill me-2 text-info"></i>Register User</a></li>
                        @endcan
                    </ul>
                </div>

                @auth
                    <!-- User Profile & Account Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border d-flex align-items-center gap-2 px-2 py-1 dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem;">
                            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold" style="width: 26px; height: 26px; font-size: 0.75rem;">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <span class="d-none d-lg-inline fw-semibold text-dark text-truncate" style="max-width: 140px;">
                                {{ Auth::user()->name }}
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 240px; font-size: 0.82rem;">
                            <li class="px-3 py-2 border-bottom bg-light">
                                <div class="fw-bold text-dark text-truncate">{{ Auth::user()->name }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ Auth::user()->email }}</div>
                                <span class="badge bg-warning text-dark mt-1" style="font-size: 0.65rem;">
                                    {{ Auth::user()->roles->first()?->name ?? 'Government User' }}
                                </span>
                            </li>
                            @can('view', Auth::user())
                                <li>
                                    <a class="dropdown-item py-2" href="{{ route('users.show', Auth::user()) }}">
                                        <i class="bi bi-person-circle me-2 text-primary"></i>My Profile
                                    </a>
                                </li>
                            @endcan
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item py-2 text-danger fw-semibold d-flex align-items-center">
                                        <i class="bi bi-box-arrow-right me-2 text-danger"></i>Sign Out / Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>

                    <!-- Direct Header Quick Logout Button -->
                    <form action="{{ route('logout') }}" method="POST" class="d-inline m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-2 py-1 fw-semibold shadow-sm" title="Sign out / Logout of NPC-TMS" style="font-size: 0.8rem;">
                            <i class="bi bi-box-arrow-right"></i>
                            <span class="d-none d-md-inline">Logout</span>
                        </button>
                    </form>
                @endauth
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="p-3 p-lg-4">
            <!-- Alert Messages -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Government Footer -->
        <footer class="gov-footer mt-auto">
            <div class="container-fluid d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-semibold text-dark">Northern Provincial Council</span> | Provincial Treasury, Finance & Planning Division
                </div>
                <div class="text-muted">
                    Democratic Socialist Republic of Sri Lanka &copy; {{ date('Y') }} NPC-TMS v2.0
                </div>
            </div>
        </footer>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar-wrapper').classList.toggle('show');
        });
    </script>
    @stack('scripts')
</body>
</html>


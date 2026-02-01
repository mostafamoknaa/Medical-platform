<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dashboard') }} | Medical Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin_dashboard.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="dark-mode">
    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <span class="logo-icon"><i class="fas fa-hand-holding-medical"></i></span>
                    <span class="logo-text">MediAdmin</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-view="overview">
                    <span class="icon"><i class="fas fa-chart-pie"></i></span>
                    <span class="text">{{ __('dashboard') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="inbox">
                    <span class="icon"><i class="fas fa-inbox"></i></span>
                    <span class="text">{{ __('inbox') }}</span>
                    <span class="badge badge-danger notification-badge"
                        style="display: none; margin-inline-start: auto;" id="sidebar-inbox-badge">0</span>
                </a>
                <a href="#" class="nav-item" data-view="users">
                    <span class="icon"><i class="fas fa-users"></i></span>
                    <span class="text">{{ __('users') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="providers">
                    <span class="icon"><i class="fas fa-user-md"></i></span>
                    <span class="text">{{ __('providers') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="departments">
                    <span class="icon"><i class="fas fa-hospital"></i></span>
                    <span class="text">{{ __('departments') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="specialties">
                    <span class="icon"><i class="fas fa-microscope"></i></span>
                    <span class="text">{{ __('specialties') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="services">
                    <span class="icon"><i class="fas fa-concierge-bell"></i></span>
                    <span class="text">{{ __('services') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="healthtips">
                    <span class="icon"><i class="fas fa-heartbeat"></i></span>
                    <span class="text">{{ __('health_tips') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="schedules">
                    <span class="icon"><i class="fas fa-calendar-alt"></i></span>
                    <span class="text">{{ __('schedules') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="orders">
                    <span class="icon"><i class="fas fa-box"></i></span>
                    <span class="text">{{ __('orders') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="payouts">
                    <span class="icon"><i class="fas fa-money-bill-wave"></i></span>
                    <span class="text">{{ __('payouts') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="pricing">
                    <span class="icon"><i class="fas fa-tags"></i></span>
                    <span class="text">{{ __('pricing') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="payments">
                    <span class="icon"><i class="fas fa-credit-card"></i></span>
                    <span class="text">{{ __('payments') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="content">
                    <span class="icon"><i class="fas fa-file-alt"></i></span>
                    <span class="text">{{ __('content') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="marketing">
                    <span class="icon"><i class="fas fa-bullhorn"></i></span>
                    <span class="text">{{ __('marketing') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="support">
                    <span class="icon"><i class="fas fa-headset"></i></span>
                    <span class="text">{{ __('support') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="reports">
                    <span class="icon"><i class="fas fa-chart-line"></i></span>
                    <span class="text">{{ __('reports') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="security">
                    <span class="icon"><i class="fas fa-shield-alt"></i></span>
                    <span class="text">{{ __('security') }}</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="topbar">
                <div class="search-box">
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <button id="mobile-sidebar-toggle" class="btn-icon" style="display: none;">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="search-box">
                    </div>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <button onclick="navigate('inbox')" class="btn-icon" style="position: relative;">
                        <i class="fas fa-bell"></i>
                        <span class="dot-badge" style="display: none;" id="topbar-notif-dot"></span>
                    </button>
                    <div class="admin-profile-wrapper">
                        <div class="admin-profile" id="admin-profile-toggle">
                            <span id="admin-name">Admin</span>
                            <div class="avatar"><i class="fas fa-user-circle"></i></div>
                        </div>

                        <div class="profile-dropdown" id="profile-dropdown">
                            <button id="theme-toggle" class="dropdown-item">
                                <span class="icon"><i class="fas fa-moon"></i></span>
                                <span class="text">{{ __('theme') }}</span>
                            </button>
                            <button id="lang-toggle" class="dropdown-item">
                                <span class="icon"><i class="fas fa-globe"></i></span>
                                <span class="text">{{ __('language') }}</span>
                            </button>
                            <div class="dropdown-divider"></div>
                            <button onclick="logout()" class="dropdown-item" style="color: var(--danger)">
                                <span class="icon"><i class="fas fa-sign-out-alt"></i></span>
                                <span class="text">{{ __('logout') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div id="view-content" class="view-container">
                <div class="loading-spinner"></div>
            </div>
        </main>
    </div>

    <!-- Reusable Modal -->
    <div id="modal-overlay" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 id="modal-title">Action</h2>
                <button onclick="closeModal()" class="btn-icon">✕</button>
            </div>
            <div id="modal-body" class="modal-content">
            </div>
        </div>
    </div>

    <script src="{{ asset('js/admin_dashboard.js') }}"></script>
</body>

</html>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dashboard') }} | Medical Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin_dashboard.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dark-mode">
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <span class="logo-icon">⚕️</span>
                    <span class="logo-text">MediAdmin</span>
                </div>
            </div>
            
            <nav class="sidebar-nav" style="overflow-y: auto;">
                <a href="#" class="nav-item active" data-view="overview">
                    <span class="icon">📊</span>
                    <span class="text">{{ __('dashboard') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="users">
                    <span class="icon">👥</span>
                    <span class="text">{{ __('users') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="providers">
                    <span class="icon">👨‍⚕️</span>
                    <span class="text">{{ __('providers') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="departments">
                    <span class="icon">🏢</span>
                    <span class="text">{{ __('departments') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="specialties">
                    <span class="icon">🧪</span>
                    <span class="text">{{ __('specialties') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="schedules">
                    <span class="icon">📅</span>
                    <span class="text">{{ __('schedules') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="orders">
                    <span class="icon">📦</span>
                    <span class="text">{{ __('orders') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="payouts">
                    <span class="icon">💰</span>
                    <span class="text">{{ __('payouts') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="pricing">
                    <span class="icon">🏷️</span>
                    <span class="text">{{ __('pricing') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="payments">
                    <span class="icon">💳</span>
                    <span class="text">{{ __('payments') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="reports">
                    <span class="icon">📈</span>
                    <span class="text">{{ __('reports') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="content">
                    <span class="icon">📝</span>
                    <span class="text">{{ __('content') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="security">
                    <span class="icon">🛡️</span>
                    <span class="text">{{ __('security') }}</span>
                </a>
                <a href="#" class="nav-item" data-view="marketing">
                    <span class="icon">📢</span>
                    <span class="text">{{ __('marketing') }}</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="topbar">
                <div class="search-box">
                </div>
                <div class="admin-profile-wrapper">
                    <div class="admin-profile" id="admin-profile-toggle">
                        <span id="admin-name">Admin</span>
                        <div class="avatar">👤</div>
                    </div>
                    
                    <div class="profile-dropdown" id="profile-dropdown">
                        <button id="theme-toggle" class="dropdown-item">
                            <span class="icon">🌓</span>
                            <span class="text">{{ __('theme') }}</span>
                        </button>
                        <button id="lang-toggle" class="dropdown-item">
                            <span class="icon">🌐</span>
                            <span class="text">{{ __('language') }}</span>
                        </button>
                        <div class="dropdown-divider"></div>
                        <button onclick="logout()" class="dropdown-item" style="color: var(--danger)">
                            <span class="icon">🚪</span>
                            <span class="text">{{ __('logout') }}</span>
                        </button>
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

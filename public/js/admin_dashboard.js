document.addEventListener('DOMContentLoaded', () => {
    const viewContent = document.getElementById('view-content');
    const navItems = document.querySelectorAll('.nav-item');
    const modalOverlay = document.getElementById('modal-overlay');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');

    // Selectors initialized later as they might be in the dropdown
    let langToggle, themeToggle;
    let currentLocale = document.documentElement.lang;
    let translations = {};
    let activeChart = null;
    window.itemStore = {};
    let unreadCount = parseInt(localStorage.getItem('unread_notifications') || '0');
    let currentSearch = '';
    let currentFilters = {};

    // Theme Management
    const initTheme = () => {
        const savedTheme = localStorage.getItem('theme') || 'dark';
        if (savedTheme === 'light') {
            document.body.classList.remove('dark-mode');
        } else {
            document.body.classList.add('dark-mode');
        }
    };

    // Dropdown Logic
    const initDropdown = () => {
        const toggle = document.getElementById('admin-profile-toggle');
        const dropdown = document.getElementById('profile-dropdown');
        langToggle = document.getElementById('lang-toggle');
        themeToggle = document.getElementById('theme-toggle');

        if (toggle && dropdown) {
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdown.classList.toggle('active');
            });

            document.addEventListener('click', () => {
                dropdown.classList.remove('active');
            });

            dropdown.addEventListener('click', (e) => e.stopPropagation());
        }

        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                document.body.classList.toggle('dark-mode');
                const isDark = document.body.classList.contains('dark-mode');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            });
        }

        if (langToggle) {
            langToggle.addEventListener('click', () => {
                const newLang = currentLocale === 'ar' ? 'en' : 'ar';
                const url = new URL(window.location.href);
                url.searchParams.set('lang', newLang);
                window.location.href = url.toString();
            });
        }
    };

    // Auth Check
    const token = localStorage.getItem('admin_token');
    if (!token && !window.location.pathname.includes('/admin/login')) {
        window.location.href = '/admin/login';
        return;
    }

    // Initialize
    initTheme();
    initDropdown();

    // API Helper
    async function apiFetch(endpoint, options = {}) {
        const headers = {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json',
            ...(options.headers || {})
        };

        try {
            const response = await fetch(endpoint, { ...options, headers });

            if (response.status === 401 || response.status === 403) {
                localStorage.removeItem('admin_token');
                window.location.href = '/admin/login';
                return;
            }

            return response;
        } catch (e) {
            console.error('API Error:', e);
            return null;
        }
    }

    // Validation Helper
    const displayValidationErrors = (errors) => {
        clearValidationErrors();
        for (const field in errors) {
            // Try to find input by ID or name
            const input = document.getElementById(`notif-${field}`) ||
                document.getElementById(`u-${field}`) ||
                document.getElementById(`d-${field}`) ||
                document.getElementById(`s-${field}`) ||
                document.getElementById(`c-${field}`) ||
                document.getElementById(`p-${field}`);

            if (input) {
                input.style.borderColor = 'var(--danger)';
                const errSpan = document.createElement('span');
                errSpan.className = 'val-error';
                errSpan.style.color = 'var(--danger)';
                errSpan.style.fontSize = '0.8rem';
                errSpan.style.display = 'block';
                errSpan.style.marginTop = '0.2rem';
                errSpan.innerText = errors[field][0];
                input.parentNode.appendChild(errSpan);
            }
        }
    };

    const clearValidationErrors = () => {
        document.querySelectorAll('.val-error').forEach(el => el.remove());
        document.querySelectorAll('input, select, textarea').forEach(el => {
            el.style.borderColor = '';
        });
    };

    // Load Translations
    async function loadTranslations(lang) {
        try {
            const response = await fetch(`/lang/${lang}.json`);
            translations = await response.json();
            return translations;
        } catch (e) {
            console.error('Failed to load translations', e);
        }
    }

    // Modal Logic
    window.openModal = (title, contentHTML) => {
        modalTitle.innerText = title;
        modalBody.innerHTML = contentHTML;
        modalOverlay.classList.add('active');
    };

    window.closeModal = () => {
        modalOverlay.classList.remove('active');
    };

    // Sidebar Mobile Logic
    const initMobileSidebar = () => {
        const toggleBtn = document.getElementById('mobile-sidebar-toggle');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        if (toggleBtn && sidebar && overlay) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.add('active');
                overlay.classList.add('active');
            });

            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });

            // Close sidebar when navigating
            const navLinks = document.querySelectorAll('.nav-item');
            navItems.forEach(item => {
                item.addEventListener('click', () => {
                    const view = item.dataset.view;
                    navigate(view, 1, true); // Reset filters when navigating via sidebar
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            });
        }
    };
    initMobileSidebar();

    // Notification Badge Logic
    const updateBadges = async () => {
        const inboxBadge = document.getElementById('sidebar-inbox-badge');
        const topbarDot = document.getElementById('topbar-notif-dot');

        try {
            const res = await apiFetch('/api/admin/notifications/unread-stats');
            if (res && res.ok) {
                const data = await res.json();
                const count = parseInt(data.unread_count) || 0;

                if (count > 0) {
                    if (inboxBadge) {
                        inboxBadge.innerText = count;
                        inboxBadge.style.setProperty('display', 'inline-block', 'important');
                    }
                    if (topbarDot) {
                        topbarDot.style.setProperty('display', 'block', 'important');
                    }
                } else {
                    if (inboxBadge) inboxBadge.style.display = 'none';
                    if (topbarDot) topbarDot.style.display = 'none';
                }
            }
        } catch (e) {
            console.error('Failed to update badges', e);
        }
    };

    window.addNotification = (count = 1) => {
        unreadCount += count;
        updateBadges();
    };

    window.clearNotifications = () => {
        unreadCount = 0;
        updateBadges();
    };
    // Filters & Search Helper
    const renderFilterControls = (view, configs = []) => {
        const hasSearch = configs.includes('search');
        const hasRole = configs.includes('role');
        const hasStatus = configs.includes('status');
        const hasDept = configs.includes('dept');
        const hasSpec = configs.includes('spec');
        const hasType = configs.includes('type');

        return `
            <div class="filters-bar" style="display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; align-items: center; background: var(--glass-bg); padding: 1rem; border-radius: 16px; border: 1px solid var(--glass-border);">
                ${hasSearch ? `
                    <div style="flex: 1; min-width: 200px; position: relative;">
                        <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-dim);"></i>
                        <input type="text" id="search-input" placeholder="${translations.search || 'Search...'}" value="${currentSearch}" 
                               style="width: 100%; padding: 0.8rem 1rem 0.8rem 2.5rem; border-radius: 12px; border: 1px solid var(--glass-border); background: var(--bg-primary); color: var(--text-primary);">
                    </div>
                ` : ''}

                ${hasRole ? `
                    <select id="filter-role" class="filter-select" style="padding: 0.8rem; border-radius: 12px; border: 1px solid var(--glass-border); background: var(--bg-primary); color: var(--text-primary);">
                        <option value="">${translations.all_roles || 'All Roles'}</option>
                        <option value="user" ${currentFilters.role === 'user' ? 'selected' : ''}>User</option>
                        <option value="provider" ${currentFilters.role === 'provider' ? 'selected' : ''}>Provider</option>
                        <option value="employee" ${currentFilters.role === 'employee' ? 'selected' : ''}>Employee</option>
                        <option value="accountant" ${currentFilters.role === 'accountant' ? 'selected' : ''}>Accountant</option>
                        <option value="admin" ${currentFilters.role === 'admin' ? 'selected' : ''}>Admin</option>
                    </select>
                ` : ''}

                ${hasStatus ? `
                    <select id="filter-status" class="filter-select" style="padding: 0.8rem; border-radius: 12px; border: 1px solid var(--glass-border); background: var(--bg-primary); color: var(--text-primary);">
                        <option value="">${translations.all_statuses || 'All Statuses'}</option>
                        ${view === 'providers' ? `
                            <option value="pending" ${currentFilters.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="approved" ${currentFilters.status === 'approved' ? 'selected' : ''}>Approved</option>
                            <option value="rejected" ${currentFilters.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                        ` : ''}
                        ${view === 'orders' ? `
                            <option value="pending" ${currentFilters.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="completed" ${currentFilters.status === 'completed' ? 'selected' : ''}>Completed</option>
                            <option value="cancelled" ${currentFilters.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        ` : ''}
                        ${view === 'payouts' ? `
                            <option value="pending" ${currentFilters.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="approved" ${currentFilters.status === 'approved' ? 'selected' : ''}>Approved</option>
                            <option value="rejected" ${currentFilters.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                        ` : ''}
                    </select>
                ` : ''}
                
                ${hasDept && window.deptsList ? `
                    <select id="filter-dept" class="filter-select" style="padding: 0.8rem; border-radius: 12px; border: 1px solid var(--glass-border); background: var(--bg-primary); color: var(--text-primary);">
                        <option value="">${translations.all_departments || 'All Departments'}</option>
                        ${window.deptsList.map(d => `<option value="${d.id}" ${currentFilters.department_id == d.id ? 'selected' : ''}>${d.name_en || d.name}</option>`).join('')}
                    </select>
                ` : ''}
                ${hasType ? `
                    <select id="filter-type" class="filter-select" style="padding: 0.8rem; border-radius: 12px; border: 1px solid var(--glass-border); background: var(--bg-primary); color: var(--text-primary);">
                        <option value="">${translations.all_types || 'All Types'}</option>
                        <option value="deposit" ${currentFilters.type === 'deposit' ? 'selected' : ''}>Deposit</option>
                        <option value="withdrawal" ${currentFilters.type === 'withdrawal' ? 'selected' : ''}>Withdrawal</option>
                        <option value="payment" ${currentFilters.type === 'payment' ? 'selected' : ''}>Payment</option>
                        <option value="refund" ${currentFilters.type === 'refund' ? 'selected' : ''}>Refund</option>
                    </select>
                ` : ''}

                <button id="apply-filters" class="btn-primary" style="width: auto; padding: 0.8rem 1.5rem;">${translations.apply || 'Apply'}</button>
            </div>
        `;
    };

    const attachFilterListeners = (view) => {
        const searchInput = document.getElementById('search-input');
        const applyBtn = document.getElementById('apply-filters');

        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    currentSearch = searchInput.value;
                    navigate(view, 1);
                }
            });
        }

        if (applyBtn) {
            applyBtn.addEventListener('click', () => {
                if (searchInput) currentSearch = searchInput.value;

                const roleSel = document.getElementById('filter-role');
                if (roleSel) currentFilters.role = roleSel.value;

                const statusSel = document.getElementById('filter-status');
                if (statusSel) currentFilters.status = statusSel.value;

                const deptSel = document.getElementById('filter-dept');
                if (deptSel) currentFilters.department_id = deptSel.value;

                const typeSel = document.getElementById('filter-type');
                if (typeSel) currentFilters.type = typeSel.value;

                navigate(view, 1);
            });
        }
    };

    // Router
    const routes = {
        overview: renderOverview,
        users: renderUsers,
        providers: renderProviders,
        departments: renderDepartments,
        specialties: renderSpecialties,
        schedules: renderSchedules,
        orders: renderOrders,
        payouts: renderPayouts,
        pricing: renderPricing,
        payments: renderPayments,
        reports: renderReports,
        content: renderContent,
        healthtips: renderHealthTips,
        services: renderServices,
        security: renderSecurity,
        marketing: renderMarketing,
        inbox: renderInbox,
        support: renderSupport
    };

    window.navigate = function (view, page = 1, resetFilters = false) {
        if (resetFilters) {
            currentSearch = '';
            currentFilters = {};
        }

        const navItemsList = document.querySelectorAll('.nav-item');
        navItemsList.forEach(item => {
            item.classList.toggle('active', item.dataset.view === view);
        });

        const vContent = document.getElementById('view-content');
        vContent.innerHTML = '<div class="loading-spinner"></div>';
        if (activeChart) activeChart.destroy();

        if (routes[view]) {
            if (view === 'inbox') clearNotifications();
            routes[view](page);
        }
    };

    function renderPagination(meta, view) {
        if (meta.last_page <= 1) return '';

        let links = '';
        for (let i = 1; i <= meta.last_page; i++) {
            links += `<button onclick="navigate('${view}', ${i})" class="btn-icon ${meta.current_page === i ? 'active' : ''}" style="min-width: 40px; justify-content: center;">${i}</button>`;
        }

        return `
            <div class="pagination-wrapper" style="margin-top: 2rem; display: flex; gap: 0.5rem; justify-content: center;">
                <button onclick="navigate('${view}', ${meta.current_page - 1})" ${meta.current_page === 1 ? 'disabled' : ''} class="btn-icon"><i class="fas fa-chevron-left"></i></button>
                    ${links}
                <button onclick="navigate('${view}', ${meta.current_page + 1})" ${meta.current_page === meta.last_page ? 'disabled' : ''} class="btn-icon"><i class="fas fa-chevron-right"></i></button>
            </div>
        `;
    }

    let securityRefreshTimer = null;
    let currentView = 'security'; // Track current view for auto-refresh
    let currentSecurityPage = 1;

    async function renderSecurity(page = 1) {
        if (securityRefreshTimer) clearInterval(securityRefreshTimer);
        currentSecurityPage = page;

        const res = await apiFetch(`/api/admin/security-stats?page=${page}`);
        if (!res || !res.ok) return;
        const data = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.security || 'Security'}</h1>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn-primary" style="background: var(--success);" onclick="downloadBackup()">
                        <i class="fas fa-download"></i> ${translations.download_backup || 'Download Backup'}
                    </button>
                    <button class="btn-primary" onclick="scanSystem()">
                        <i class="fas fa-shield-virus"></i> ${translations.scan_system || 'Scan System'}
                    </button>
                    <button class="btn-icon" onclick="renderSecurity()" title="Refresh"><i class="fas fa-sync-alt"></i></button>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3 style="color: var(--text-dim); font-size: 0.9rem;">${translations.backup_status || 'Backup Status'}</h3>
                    <p style="font-size: 1.5rem; font-weight: 700; color: ${data.backup_status === 'Healthy' ? 'var(--success)' : 'var(--danger)'}; margin: 0.5rem 0;">${data.backup_status}</p>
                    <p style="font-size: 0.8rem; color: var(--text-dim);">${translations.last_backup || 'Last'}: ${data.last_backup}</p>
                </div>
                <div class="stat-card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="color: var(--text-dim); font-size: 0.9rem;">${translations.system_security || 'System Security'}</h3>
                        <span class="pulse-dot"></span>
                    </div>
                    <p style="font-size: 1.5rem; font-weight: 700; color: var(--accent-primary); margin: 0.5rem 0;">Level ${data.security_level}</p>
                    <p style="font-size: 0.8rem; color: var(--text-dim);">SSL: Active | Firewall: On</p>
                </div>
                <div class="stat-card">
                    <h3 style="color: var(--text-dim); font-size: 0.9rem;">${translations.login_attempts || 'Login Attempts'}</h3>
                    <p style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary); margin: 0.5rem 0;">${data.login_attempts}</p>
                    <p style="font-size: 0.8rem; color: var(--text-dim);"><i class="fas fa-history" style="color: var(--accent-primary)"></i> ${translations.last_24h || 'Last 24 Hours'}</p>
                </div>
            </div>

            <div class="data-table-container" style="margin-top: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 1.5rem;">
                    <h3 style="margin: 0;">${translations.security_audit_logs || 'Security Audit Logs'}</h3>
                    <small style="color: var(--text-dim)">Autoupdating...</small>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>${translations.time || 'Time'}</th>
                            <th>${translations.user || 'User'}</th>
                            <th>${translations.action || 'Action'}</th>
                            <th>${translations.ip_address || 'IP Address'}</th>
                            <th>${translations.status || 'Status'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.recent_logs.map(log => `
                            <tr>
                                <td>${log.time}</td>
                                <td>${log.user}</td>
                                <td>${log.action}</td>
                                <td>${log.ip}</td>
                                <td><span class="badge ${log.status === 'success' ? 'badge-success' : (log.status === 'pending' ? 'badge-warning' : 'badge-danger')}">${log.status.toUpperCase()}</span></td>
                            </tr>
                        `).join('')}
                        ${data.recent_logs.length === 0 ? '<tr><td colspan="5" style="text-align: center; padding: 2rem;">No audit logs found.</td></tr>' : ''}
                    </tbody>
                </table>
                ${data.pagination ? `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid var(--glass-border);">
                        <div style="color: var(--text-dim); font-size: 0.9rem;">
                            Page ${data.pagination.current_page} of ${data.pagination.last_page} (${data.pagination.total} total logs)
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <button class="btn-icon" onclick="renderSecurity(${data.pagination.current_page - 1})" ${data.pagination.current_page === 1 ? 'disabled' : ''} title="Previous">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button class="btn-icon" onclick="renderSecurity(${data.pagination.current_page + 1})" ${data.pagination.current_page === data.pagination.last_page ? 'disabled' : ''} title="Next">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                ` : ''}
            </div>
        `;

        // Set auto-refresh
        securityRefreshTimer = setTimeout(() => {
            if (currentView === 'security') renderSecurity(currentSecurityPage);
        }, 30000);
    }

    // Expose to global scope for onclick handlers
    window.renderSecurity = renderSecurity;

    window.showStatusHelp = () => {
        Swal.fire({
            title: translations.audit_guide_title || 'Audit Log Status Guide',
            html: `
                <div style="text-align: ${currentLocale === 'ar' ? 'right' : 'left'}; line-height: 1.6;">
                    <p><span class="badge badge-success">Success</span>: ${translations.audit_success_desc || 'The action was authorized and completed successfully.'}</p>
                    <p><span class="badge badge-danger">Failed</span>: ${translations.audit_failed_desc || 'An unauthorized attempt or a system error prevented the action.'}</p>
                    <p><i>${translations.audit_note || 'Note: Failed login attempts are automatically flagged for review.'}</i></p>
                </div>
            `,
            icon: 'info',
            confirmButtonText: translations.ok || 'OK'
        });
    };

    window.downloadBackup = async () => {
        const token = localStorage.getItem('admin_token');
        Swal.fire({
            title: translations.generating_backup || 'Generating Backup...',
            text: translations.backup_desc || 'Please wait while we prepare your encrypted system archive.',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const res = await fetch('/api/admin/download-backup', {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            if (res && res.ok) {
                const blob = await res.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `medical_backup_${new Date().toISOString().split('T')[0]}.zip`; // Standard Spatie backup is zip
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                Swal.fire(translations.ready || 'Ready!', translations.backup_ready_desc || 'Backup generated. Your file is in the browser Downloads folder.', 'success');
                renderSecurity(); // Refresh logs
            } else {
                throw new Error('Backup failed');
            }
        } catch (e) {
            Swal.fire('Error!', 'Failed to generate backup.', 'error');
        }
    };

    window.scanSystem = async () => {
        Swal.fire({
            title: translations.scanning_system || 'Scanning System...',
            html: translations.scan_progress || 'Checking database and integrity...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        const res = await apiFetch('/api/admin/system-scan');
        if (res && res.ok) {
            renderSecurity(); // Refresh logs in background
            const data = await res.json();
            let details = `<div style="text-align: left; margin-top: 1.5rem; display: flex; flex-direction: column; gap: 0.8rem;">`;

            for (const [key, val] of Object.entries(data.checks)) {
                const statusColor = val.status === 'OK' ? 'var(--success)' : (val.status === 'Warning' ? 'var(--accent-secondary)' : 'var(--danger)');
                const statusText = val.status === 'OK' ? 'PASS' : (val.status === 'Warning' ? 'WARN' : 'FAIL');

                details += `
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--glass-border); padding-bottom: 0.5rem;">
                        <span style="color: var(--text-dim); text-transform: capitalize;">${key.replace('_', ' ')}</span>
                        <div style="text-align: right;">
                            <span style="color: ${statusColor}; font-weight: 700; font-size: 0.8rem;">${statusText}</span>
                            ${val.status !== 'OK' ? `<br><small style="color: var(--text-dim); font-size: 0.7rem;">${val.message}</small>` : ''}
                        </div>
                    </div>
                `;
            }
            details += `</div>`;

            Swal.fire({
                title: data.healthy ? (translations.scan_complete || 'Scan Complete') : (translations.scan_warning || 'Scan Warning'),
                html: `<p>${data.message}</p>${details}`,
                icon: data.healthy ? 'success' : 'warning',
                confirmButtonText: translations.ok || 'OK'
            });
        }
    };

    async function renderReports() {
        const res = await apiFetch('/api/admin/financial-reports');
        if (!res || !res.ok) return;
        const data = await res.json();

        // Localized Labels
        const labelsRevenue = translations.revenue || 'Revenue';
        const labelsProfit = translations.net_profit || 'Net Profit';
        const labelsTax = translations.tax || 'Tax';
        const labelsProviders = translations.providers || 'Providers';
        const labelsPlatform = translations.platform || 'Platform';

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.reports || 'Reports'}</h1>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn-icon" style="background: #1d7331; color: white; border: none;" onclick="exportReports('excel')">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3 style="color: var(--text-dim); font-size: 0.9rem;">${labelsRevenue}</h3>
                    <p style="font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin: 0.5rem 0;">$${data.total_revenue}</p>
                    <p style="font-size: 0.8rem; color: var(--success);"><i class="fas fa-arrow-up"></i> 12% ${translations.from_last_month || 'from last month'}</p>
                </div>
                <div class="stat-card" style="border-left: 4px solid var(--accent-primary);">
                    <h3 style="color: var(--text-dim); font-size: 0.9rem;">${labelsPlatform} (20%)</h3>
                    <p style="font-size: 1.8rem; font-weight: 700; color: var(--accent-primary); margin: 0.5rem 0;">$${data.platform_share}</p>
                </div>
                <div class="stat-card">
                    <h3 style="color: var(--text-dim); font-size: 0.9rem;">${translations.provider_earnings || 'Provider Earnings'}</h3>
                    <p style="font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin: 0.5rem 0;">$${data.provider_share}</p>
                </div>
                <div class="stat-card">
                    <h3 style="color: var(--text-dim); font-size: 0.9rem;">${labelsProfit}</h3>
                    <p style="font-size: 1.8rem; font-weight: 700; color: var(--success); margin: 0.5rem 0;">$${data.net_profit}</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-top: 2rem;">
                <div class="chart-container" style="background: var(--bg-secondary); padding: 2rem; border-radius: 24px; border: 1px solid var(--glass-border);">
                    <h3 style="margin-bottom: 1.5rem;">${translations.revenue_performance || 'Revenue Performance'}</h3>
                    <canvas id="revenueChart" style="max-height: 300px;"></canvas>
                </div>
                <div class="chart-container" style="background: var(--bg-secondary); padding: 2rem; border-radius: 24px; border: 1px solid var(--glass-border);">
                    <h3 style="margin-bottom: 1.5rem;">${translations.expense_breakdown || 'Expense Breakdown'}</h3>
                    <canvas id="expenseChart" style="max-height: 300px;"></canvas>
                </div>
            </div>
        `;

        new Chart(document.getElementById('revenueChart'), {
            type: 'line',
            data: {
                labels: (data.monthly_data && data.monthly_data.length > 0) ? data.monthly_data.map(d => d.month) : ['N/A'],
                datasets: [{
                    label: labelsRevenue,
                    data: (data.monthly_data && data.monthly_data.length > 0) ? data.monthly_data.map(d => d.revenue) : [0],
                    borderColor: '#3b82f6',
                    tension: 0.4,
                    fill: true,
                    backgroundColor: 'rgba(59, 130, 246, 0.1)'
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('expenseChart'), {
            type: 'doughnut',
            data: {
                labels: [labelsPlatform, labelsProviders, labelsTax],
                datasets: [{
                    data: [data.platform_share, data.provider_share, data.tax],
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b']
                }]
            }
        });

        window.exportReports = async (type) => {
            if (type === 'excel') {
                // Header Row
                const csvRows = [
                    ['Report Date', new Date().toLocaleString()],
                    [],
                    ['Summary Category', 'Amount'],
                    [labelsRevenue, `$${data.total_revenue}`],
                    [labelsPlatform, `$${data.platform_share}`],
                    [labelsProviders, `$${data.provider_share}`],
                    [labelsTax, `$${data.tax}`],
                    [labelsProfit, `$${data.net_profit}`],
                    [],
                    ['Monthly Breakdown'],
                    ['Month', 'Total Revenue', 'Platform Share (20%)', 'Provider Earnings (80%)', 'Estimated Tax (14%)', 'Orders Count']
                ];

                // Append Monthly Detailed Data
                if (data.monthly_data && data.monthly_data.length > 0) {
                    data.monthly_data.forEach(item => {
                        csvRows.push([
                            item.month,
                            `$${item.revenue}`,
                            `$${item.platform}`,
                            `$${item.providers}`,
                            `$${item.tax}`,
                            item.count
                        ]);
                    });
                }

                const csvString = csvRows.map(row => row.join(',')).join('\n');
                // Add UTF-8 BOM to fix Arabic encoding in Excel
                const blob = new Blob(['\uFEFF' + csvString], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
                link.download = `Detailed_Report_${timestamp}.csv`;
                link.click();
            }
        };
    }

    async function renderSupport(page = 1) {
        const res = await apiFetch(`/api/admin/support/tickets?page=${page}`);
        if (!res || !res.ok) return;
        const result = await res.json();
        const tickets = result.data || [];

        tickets.forEach(t => { window.itemStore['ticket_' + t.id] = t; });

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.support || 'Support Tickets'}</h1>
            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>ID</th><th>User</th><th>Subject</th><th>Priority</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${tickets.map(t => `
                            <tr>
                                <td>#${t.id}</td>
                                <td>${t.user?.name} <br><small>${t.user?.role}</small></td>
                                <td>${t.subject}</td>
                                <td><span class="badge" style="background: ${t.priority === 'high' ? 'rgba(239, 68, 68, 0.15)' : 'rgba(59, 130, 246, 0.15)'}; color: ${t.priority === 'high' ? '#dc2626' : '#3b82f6'}">${t.priority}</span></td>
                                <td><span class="badge ${getStatusBadge(t.status)}">${t.status}</span></td>
                                <td>
                                    <button onclick="viewTicket(${t.id})" class="btn-icon"><i class="fas fa-comment-dots"></i> Reply</button>
                                </td>
                            </tr>
                        `).join('')}
                        ${tickets.length === 0 ? '<tr><td colspan="6" style="text-align: center; padding: 2rem;">No support tickets found.</td></tr>' : ''}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'support')}
        `;
    }

    window.viewTicket = async (id) => {
        const res = await apiFetch(`/api/admin/support/tickets/${id}`);
        const t = await res.json();

        openModal(`Ticket #${t.id}: ${t.subject}`, `
            <div style="display: flex; flex-direction: column; height: 500px; gap: 1.5rem;">
                <div id="chat-messages" style="flex: 1; overflow-y: auto; padding: 1.5rem; background: var(--bg-primary); border-radius: 20px; display: flex; flex-direction: column; gap: 1.25rem; border: 1px solid var(--glass-border);">
                    ${t.messages.map(m => {
            const isAdmin = m.user_id !== t.user_id;
            return `
                        <div style="align-self: ${isAdmin ? 'flex-end' : 'flex-start'}; max-width: 85%; min-width: 120px; 
                                    background: ${isAdmin ? 'var(--accent-primary)' : 'var(--bg-secondary)'}; 
                                    color: ${isAdmin ? 'white' : 'var(--text-primary)'}; 
                                    padding: 1rem 1.25rem; 
                                    border-radius: ${isAdmin ? '20px 20px 4px 20px' : '20px 20px 20px 4px'}; 
                                    position: relative;
                                    box-shadow: ${isAdmin ? '0 4px 15px rgba(14, 165, 233, 0.2)' : '0 4px 15px rgba(0,0,0,0.05)'};
                                    border: 1px solid ${isAdmin ? 'rgba(255,255,255,0.1)' : 'var(--glass-border)'};">
                            <p style="font-size: 0.95rem; line-height: 1.5; white-space: pre-wrap;" dir="auto">${m.message}</p>
                            <div style="margin-top: 0.75rem; display: flex; justify-content: space-between; align-items: center; opacity: 0.8; font-size: 0.7rem;">
                                <span>${m.user.name}</span>
                                <span>${new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
                            </div>
                        </div>
                        `;
        }).join('')}
                </div>
                <div class="form-group" style="display: flex; gap: 0.75rem; margin-top: auto; background: var(--glass-bg); padding: 0.75rem; border-radius: 16px; border: 1px solid var(--glass-border);">
                    <textarea id="reply-msg" placeholder="${translations.type_reply || 'Type your reply here...'}" 
                              style="flex: 1; min-height: 60px; max-height: 120px; border: none; background: transparent; padding: 0.5rem; resize: none; color: var(--text-primary);"></textarea>
                    <button onclick="sendReply(${t.id})" class="btn-primary" style="padding: 0; width: 50px !important; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        `);
        // Scroll to bottom
        setTimeout(() => {
            const chat = document.getElementById('chat-messages');
            if (chat) chat.scrollTop = chat.scrollHeight;
        }, 100);
    };

    window.sendReply = async (id) => {
        const msg = document.getElementById('reply-msg').value;
        if (!msg) return;

        const res = await apiFetch(`/api/admin/support/tickets/${id}/reply`, {
            method: 'POST',
            body: JSON.stringify({ message: msg }),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res && res.ok) {
            closeModal();
            renderSupport();
            Swal.fire('Sent!', 'Your reply has been sent.', 'success');
        }
    };

    // View Renderers
    async function renderOverview() {
        const res = await apiFetch('/api/admin/stats');
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load statistics.</div>`;
            return;
        }
        const data = await res.json();

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.stats_overview}</h1>
            <div class="stats-grid">
                <div class="stat-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">${translations.total_users}</h3>
                        <div style="font-size: 1.5rem; color: var(--accent-primary);"><i class="fas fa-users"></i></div>
                    </div>
                    <p>${data.total_users || 0}</p>
                </div>
                <div class="stat-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">${translations.total_providers}</h3>
                        <div style="font-size: 1.5rem; color: var(--accent-primary);"><i class="fas fa-user-md"></i></div>
                    </div>
                    <p>${data.total_providers || 0}</p>
                </div>
                <div class="stat-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">${translations.pending_verifications}</h3>
                        <div style="font-size: 1.5rem; color: var(--accent-secondary);"><i class="fas fa-user-check"></i></div>
                    </div>
                    <p style="color: var(--accent-secondary)">${data.pending_verifications || 0}</p>
                </div>
                <div class="stat-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">${translations.revenue}</h3>
                        <div style="font-size: 1.5rem; color: #fbbf24;"><i class="fas fa-wallet"></i></div>
                    </div>
                    <p style="color: var(--accent-primary)">$${(data.revenue || 0).toLocaleString()}</p>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-top: 2rem;">
                <div class="chart-container">
                    <h3 style="margin-bottom: 1rem;">Revenue Trend</h3>
                    <canvas id="revenueChart"></canvas>
                </div>
                <div class="chart-container">
                    <h3 style="margin-bottom: 1rem;">Order Status</h3>
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
    `;

        const ctxRev = document.getElementById('revenueChart').getContext('2d');
        activeChart = new Chart(ctxRev, {
            type: 'line',
            data: {
                labels: data.monthly_labels || ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Revenue',
                    data: data.monthly_revenue || [0, 0, 0, 0, 0, 0],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) { return '$' + value; }
                        }
                    }
                }
            }
        });

        const ctxStatus = document.getElementById('orderStatusChart').getContext('2d');
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: Object.keys(data.order_statuses || {}),
                datasets: [{
                    data: Object.values(data.order_statuses || {}),
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
                }]
            },
            options: { responsive: true, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
        });
    }

    async function renderUsers(page = 1) {
        let url = `/api/admin/users?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.role) url += `&role=${currentFilters.role}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const users = result.data;

        users.forEach(u => { window.itemStore['user_' + u.id] = u; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.users}</h1>
                <button onclick="editUser()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

        ${renderFilterControls('users', ['search', 'role'])}

    <div class="data-table-container">
        <table>
            <thead>
                <tr><th>${translations.name}</th><th>${translations.phone}</th><th>${translations.role}</th><th>${translations.actions}</th></tr>
            </thead>
            <tbody>
                ${users.map(u => `
                            <tr>
                                <td>${u.name}</td><td>${u.phone}</td>
                                <td><span class="badge ${u.role === 'admin' ? 'badge-danger' : 'badge-success'}">${u.role}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editUser(${u.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteUser(${u.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
            </tbody>
        </table>
    </div>
            ${renderPagination(result, 'users')}
    `;
        attachFilterListeners('users');
    }

    async function renderDepartments(page = 1) {
        let url = `/api/admin/departments?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

        const res = await apiFetch(url);
        if (!res) return;
        const result = await res.json();
        const depts = result.data;

        depts.forEach(d => { window.itemStore['dept_' + d.id] = d; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.departments}</h1>
                <button onclick="editDepartment()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

        ${renderFilterControls('departments', ['search'])}

    <div class="data-table-container">
        <table>
            <thead><tr><th>${translations.name} (AR)</th><th>${translations.name} (EN)</th><th>${translations.actions}</th></tr></thead>
            <tbody>
                ${depts.map(d => `
                            <tr>
                                <td>${d.name_ar || '---'}</td>
                                <td>${d.name_en || '---'}</td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editDepartment(${d.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteDepartment(${d.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
            </tbody>
        </table>
    </div>
            ${renderPagination(result, 'departments')}
    `;
        attachFilterListeners('departments');
    }

    async function renderSpecialties(page = 1) {
        if (!window.deptsList) {
            const dr = await apiFetch('/api/admin/departments');
            const dresult = await dr.json();
            window.deptsList = dresult.data || dresult;
        }

        let url = `/api/admin/specialties?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.department_id) url += `&department_id=${currentFilters.department_id}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const specs = result.data;

        specs.forEach(s => { window.itemStore['spec_' + s.id] = s; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.specialties}</h1>
                <button onclick="editSpecialty()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

        ${renderFilterControls('specialties', ['search', 'dept'])}

    <div class="data-table-container">
        <table>
            <thead><tr><th>${translations.name} (AR)</th><th>${translations.name} (EN)</th><th>Dept</th><th>${translations.actions}</th></tr></thead>
            <tbody>
                ${specs.map(s => `
                            <tr>
                                <td>${s.name_ar}</td><td>${s.name_en}</td>
                                <td><span class="badge">${s.department ? s.department.name_en : '---'}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editSpecialty(${s.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteSpecialty(${s.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
            </tbody>
        </table>
    </div>
            ${renderPagination(result, 'specialties')}
    `;
        attachFilterListeners('specialties');
    }

    async function renderSchedules(page = 1) {
        let url = `/api/admin/schedules?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const providers = result.data;

        providers.forEach(p => { window.itemStore['provider_sched_' + p.id] = p; });

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.schedules}</h1>

            ${renderFilterControls('schedules', ['search'])}

    <div class="data-table-container">
        <table>
            <thead><tr><th>${translations.provider}</th><th>${translations.phone}</th><th>Schedules Count</th><th>${translations.actions}</th></tr></thead>
            <tbody>
                ${providers.map(p => `
                            <tr>
                                <td>${p.user_name || 'Unknown User'}</td>
                                <td>${p.user_phone || '---'}</td>
                                <td><span class="badge">${p.schedules_count || 0}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="viewProviderSchedules(${p.id})" class="btn-icon" style="color: var(--accent-primary)" title="${translations.view_details}"><i class="fas fa-eye"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
            </tbody>
        </table>
    </div>
            ${renderPagination(result, 'schedules')}
    `;
        attachFilterListeners('schedules');
    }


    async function renderProviders(page = 1) {
        if (!window.deptsList) {
            const dr = await apiFetch('/api/admin/departments');
            const dresult = await dr.json();
            window.deptsList = dresult.data || dresult;
        }

        let url = `/api/admin/providers?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.status) url += `&status=${currentFilters.status}`;
        if (currentFilters.department_id) url += `&department_id=${currentFilters.department_id}`;

        const res = await apiFetch(url);
        if (!res) return;
        const result = await res.json();
        const providers = result.data;

        providers.forEach(p => { window.itemStore['provider_' + p.id] = p; });

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.providers}</h1>

            ${renderFilterControls('providers', ['search', 'status', 'dept'])}

    <div class="data-table-container">
        <table>
            <thead>
                <tr>
                    <th>${translations.name}</th>
                    <th>${translations.type}</th>
                    <th>Dept/Spec</th>
                    <th>${translations.status}</th>
                    <th>${translations.actions}</th>
                </tr>
            </thead>
            <tbody>
                ${providers.map(p => `
                            <tr>
                                <td>${p.user.name}</td>
                                <td>${p.provider_type}</td>
                                <td>
                                    <div style="font-size: 0.8rem;">
                                        ${p.department?.name_en || '---'}<br>
                                        <span style="color: var(--text-dim);">${p.specialty?.name_en || '---'}</span>
                                    </div>
                                </td>
                                <td><span class="badge ${p.verification_status === 'approved' ? 'badge-success' : 'badge-pending'}">${p.verification_status}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="viewProviderDocs(${p.id})" class="btn-icon"><i class="fas fa-file-medical"></i> Documents</button>
                                        ${p.verification_status === 'pending' ? `
                                            <button onclick="verifyProvider(${p.id}, 'approved')" class="btn-icon" style="background: var(--success); color: white; border: none;"><i class="fas fa-check"></i></button>
                                            <button onclick="verifyProvider(${p.id}, 'rejected')" class="btn-icon" style="background: var(--danger); color: white; border: none;"><i class="fas fa-times"></i></button>
                                        ` : ''}
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
            </tbody>
        </table>
    </div>
            ${renderPagination(result, 'providers')}
    `;
        attachFilterListeners('providers');
    }

    window.viewProviderDocs = (id) => {
        const p = window.itemStore['provider_' + id];
        const docs = [
            { name: 'ID Document', path: p.id_document },
            { name: 'License', path: p.license_document },
            { name: 'Insurance', path: p.insurance_document }
        ];

        openModal(`Documents: ${p.user.name}`, `
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            ${docs.map(doc => `
                    <div style="border: 1px solid var(--glass-border); padding: 1rem; border-radius: 12px; text-align: center;">
                        <p style="font-weight: 600; margin-bottom: 0.5rem;">${doc.name}</p>
                        ${doc.path ? `
                            <a href="/storage/${doc.path}" target="_blank" style="display: block; width: 100%; height: 150px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; text-decoration: none; color: #64748b;">
                                <span style="font-size: 2rem;">📂</span>
                            </a>
                            <a href="/storage/${doc.path}" target="_blank" style="margin-top: 0.5rem; display: block; font-size: 0.8rem; color: var(--accent-primary);">View Full File</a>
                        ` : '<p style="color: var(--danger);">Not Uploaded</p>'}
                    </div>
                `).join('')
            }
            </div>
        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
            <button onclick="verifyProvider(${p.id}, 'approved')" class="btn-primary" style="flex: 1;">Approve Provider</button>
            <button onclick="verifyProvider(${p.id}, 'rejected')" class="btn-primary" style="flex: 1; background: var(--danger);">Reject</button>
        </div>
    `);
    };

    async function renderOrders(page = 1) {
        let url = `/api/admin/orders?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.status) url += `&status=${currentFilters.status}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const orders = result.data;

        orders.forEach(o => { window.itemStore['order_' + o.id] = o; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.orders}</h1>
            </div>

            ${renderFilterControls('orders', ['search', 'status'])}
        <div class="data-table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Provider</th>
                        <th>Scheduled At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    ${orders.map(o => `
                            <tr>
                                <td>#${o.id}</td>
                                <td>
                                    <div style="font-weight: 600;">${o.user.name}</div>
                                    <div style="font-size: 0.8rem; color: var(--text-dim);">${o.phone || o.user.phone}</div>
                                </td>
                                <td>${o.service?.name || '---'}</td>
                                <td>${o.provider?.user.name || '<span style="color: var(--text-dim);">Unassigned</span>'}</td>
                                <td>${new Date(o.scheduled_at).toLocaleString()}</td>
                                <td><span class="badge ${getStatusBadge(o.status)}">${o.status}</span></td>
                                <td>
                                    <button onclick="viewOrderDetails(${o.id})" class="btn-icon"><i class="fas fa-eye"></i></button>
                                </td>
                            </tr>
                        `).join('')}
                </tbody>
            </table>
        </div>
            ${renderPagination(result, 'orders')}
    `;
        attachFilterListeners('orders');
    }

    function getStatusBadge(status) {
        switch (status) {
            case 'completed': return 'badge-success';
            case 'pending': return 'badge-pending';
            case 'cancelled': return 'badge-danger';
            default: return 'badge-pending';
        }
    }

    window.viewOrderDetails = (id) => {
        const o = window.itemStore['order_' + id];
        const isPending = o.status === 'pending';

        // Prepare Attachments HTML
        const attachmentsHtml = (o.attachments && o.attachments.length > 0)
            ? o.attachments.map(att => `
                <div class="attachment-item" style="padding: 0.8rem; border: 1px solid var(--glass-border); margin-bottom: 0.5rem; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; background: var(--bg-primary);">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-file-medical" style="color: var(--accent-primary);"></i>
                        <div>
                            <div style="font-weight: 600; font-size: 0.9rem;">${att.attachment_name || att.file_type || 'Document'}</div>
                            <span class="badge" style="font-size: 0.7rem;">${att.attachment_type || 'file'}</span>
                        </div>
                    </div>
                    <a href="/storage/${att.file_path}" target="_blank" class="btn-icon" style="color: var(--accent-primary); width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; background: rgba(59, 130, 246, 0.1); border-radius: 50%;">
                        <i class="fas fa-download"></i>
                    </a>
                </div>
            `).join('')
            : '<p style="color: var(--text-dim); font-size: 0.9rem; font-style: italic;">No attachments available.</p>';

        // Prepare Prescriptions HTML
        const prescriptionsHtml = (o.prescriptions && Array.isArray(o.prescriptions) && o.prescriptions.length > 0)
            ? `
                <div style="overflow-x: auto;">
                    <table style="width:100%; border-collapse: separate; border-spacing: 0; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: var(--bg-primary);">
                                <th style="padding:0.75rem; text-align:left; border-radius: 8px 0 0 8px;">Medicine</th>
                                <th style="padding:0.75rem; text-align:left;">Dosage</th>
                                <th style="padding:0.75rem; text-align:left; border-radius: 0 8px 8px 0;">Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${o.prescriptions.map(p => `
                                <tr>
                                    <td style="padding:0.75rem; border-bottom:1px solid var(--glass-border); font-weight: 500;">${p.medicine}</td>
                                    <td style="padding:0.75rem; border-bottom:1px solid var(--glass-border); color: var(--text-dim);">${p.dosage}</td>
                                    <td style="padding:0.75rem; border-bottom:1px solid var(--glass-border); color: var(--text-dim);">${p.duration}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `
            : '<p style="color: var(--text-dim); font-size: 0.9rem; font-style: italic;">No prescriptions added.</p>';

        openModal(`Order #${o.id} Details`, `
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; padding: 0.5rem;">
                <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border);">
                    <h4 style="margin-bottom: 1rem; color: var(--accent-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-notes-medical"></i> Order Info
                    </h4>
                    <div style="display: grid; gap: 0.8rem; font-size: 0.95rem;">
                        <p><strong>Service:</strong> <span style="color: var(--text-primary)">${o.service ? (o.service.name_ar || o.service.name_en) : '---'}</span></p>
                        <p><strong>Scheduled:</strong> <span style="color: var(--text-primary)">${new Date(o.scheduled_at).toLocaleString()}</span></p>
                        <p><strong>Status:</strong> <span class="badge ${getStatusBadge(o.status)}">${o.status}</span></p>
                    </div>
                </div>
                <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border);">
                    <h4 style="margin-bottom: 1rem; color: var(--accent-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-user-circle"></i> Customer Info
                    </h4>
                    <div style="display: grid; gap: 0.8rem; font-size: 0.95rem;">
                        <p><strong>Name:</strong> <span style="color: var(--text-primary)">${o.user.name}</span></p>
                        <p><strong>Phone:</strong> <span style="color: var(--text-primary)">${o.user.phone}</span></p>
                        <p><strong>Address:</strong> <span style="color: var(--text-primary)">${o.address}</span></p>
                    </div>
                </div>
            </div>

            ${o.notes ? `
                <div style="margin-top: 1.5rem; background: rgba(251, 191, 36, 0.05); padding: 1.5rem; border-radius: 12px; border: 1px solid rgba(251, 191, 36, 0.2);">
                    <h4 style="color: #fbbf24; margin-bottom: 0.5rem;"><i class="fas fa-sticky-note"></i> Patient Notes</h4>
                    <p style="color: var(--text-primary); line-height: 1.5;">${o.notes}</p>
                </div>
            ` : ''}
            
            ${(o.status === 'completed' || o.medical_notes || (o.attachments && o.attachments.length > 0) || (o.prescriptions && o.prescriptions.length > 0)) ? `
                <div style="margin-top: 1.5rem; border-top: 1px solid var(--glass-border); padding-top: 1.5rem;">
                    <h3 style="margin-bottom: 1rem; color: var(--text-primary); font-size: 1.2rem;">Medical Records</h3>
                    
                    ${o.medical_notes ? `
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="font-size: 1rem; color: var(--text-dim); margin-bottom: 0.5rem;">Doctor's Notes</h4>
                            <p style="background: var(--bg-secondary); padding: 1rem; border-radius: 8px; border: 1px solid var(--glass-border);">${o.medical_notes}</p>
                        </div>
                    ` : ''}

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div>
                            <h4 style="font-size: 1rem; color: var(--text-dim); margin-bottom: 0.5rem;">Prescriptions</h4>
                            <div style="background: var(--bg-secondary); padding: 1rem; border-radius: 8px; border: 1px solid var(--glass-border);">
                                ${prescriptionsHtml}
                            </div>
                        </div>
                        <div>
                            <h4 style="font-size: 1rem; color: var(--text-dim); margin-bottom: 0.5rem;">Attachments & Reports</h4>
                            <div style="background: var(--bg-secondary); padding: 1rem; border-radius: 8px; border: 1px solid var(--glass-border);">
                                ${attachmentsHtml}
                            </div>
                        </div>
                    </div>
                </div>
            ` : ''}
            
            ${isPending ? `
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button onclick="updateOrderStatus(${o.id}, 'completed')" class="btn-primary" style="flex: 1; height: 50px; font-weight: 600;">
                        <i class="fas fa-check-circle"></i> Complete Order
                    </button>
                    <button onclick="updateOrderStatus(${o.id}, 'cancelled')" class="btn-secondary" style="flex: 1; height: 50px; font-weight: 600; background: var(--danger); border-color: var(--danger);">
                        <i class="fas fa-times-circle"></i> Cancel Order
                    </button>
                </div>
            ` : (o.status !== 'completed' ? `
                <div style="margin-top: 2rem; text-align: center; padding: 1rem; background: var(--bg-primary); border-radius: 12px; border: 1px dashed var(--glass-border); color: var(--text-dim);">
                    <i class="fas fa-info-circle"></i> This order is <strong>${o.status}</strong>.
                </div>
            ` : '')}
        `);
    };

    window.updateOrderStatus = async (id, status) => {
        const res = await apiFetch(`/api/orders/${id}/status`, {
            method: 'POST',
            body: JSON.stringify({ status }),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) { closeModal(); navigate('orders'); }
    }

    async function renderPayments(page = 1) {
        let url = `/api/admin/payments?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.type) url += `&type=${currentFilters.type}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const payments = result.data;

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.payments}</h1>

            ${renderFilterControls('payments', ['search', 'type'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${payments.map(p => `
                            <tr>
                                <td>#${p.id}</td>
                                <td>${p.user?.name || '---'}</td>
                                <td><span class="badge ${p.type === 'deposit' ? 'badge-success' : 'badge-danger'}">${p.type}</span></td>
                                <td style="font-weight: 700;">$${p.amount}</td>
                                <td>${p.description || '---'}</td>
                                <td>${new Date(p.created_at).toLocaleDateString()}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'payments')}
        `;
        attachFilterListeners('payments');
    }

    async function renderPayouts(page = 1) {
        let url = `/api/admin/payouts?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.status) url += `&status=${currentFilters.status}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const payouts = result.data || [];

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.payouts}</h1>
            </div>

            ${renderFilterControls('payouts', ['search', 'status'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Provider</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${payouts.map(p => `
                            <tr>
                                <td>
                                    <div style="font-weight: 600;">${p.provider?.user ? p.provider.user.name : '---'}</div>
                                    <div style="font-size: 0.8rem; color: var(--text-dim);">${p.provider?.user ? p.provider.user.phone : '---'}</div>
                                </td>
                                <td style="font-weight: 700;">$${p.amount}</td>
                                <td>${new Date(p.created_at).toLocaleDateString()}</td>
                                <td><span class="badge ${p.status === 'approved' ? 'badge-success' : (p.status === 'rejected' ? 'badge-danger' : 'badge-pending')}">${p.status}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        ${p.status === 'pending' ? `
                                            <button onclick="updatePayoutStatus(${p.id}, 'approved')" class="btn-icon" style="color: var(--success)" title="${translations.approve}"><i class="fas fa-check-circle"></i></button>
                                            <button onclick="updatePayoutStatus(${p.id}, 'rejected')" class="btn-icon" style="color: var(--danger)" title="${translations.reject}"><i class="fas fa-times-circle"></i></button>
                                        ` : '---'}
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'payouts')}
        `;
        attachFilterListeners('payouts');
    }

    async function renderInbox(page = 1) {
        const res = await apiFetch(`/api/admin/received-notifications?page=${page}`);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const notifications = result.data || [];

        notifications.forEach(n => { window.itemStore['inbox_notif_' + n.id] = n; });

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.inbox}</h1>
            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>Title</th><th>Message Preview</th><th>Sent At</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${notifications.map(n => `
                            <tr>
                                <td style="font-weight: 600;">${n.title}</td>
                                <td>${n.message.substring(0, 50)}${n.message.length > 50 ? '...' : ''}</td>
                                <td>${new Date(n.sent_at).toLocaleString()}</td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="viewInboxDetails(${n.id})" class="btn-icon" title="View Details"><i class="fas fa-eye"></i></button>
                                        <button onclick="deleteReceivedNotification(${n.id})" class="btn-icon" style="color: var(--danger)" title="Delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                        ${notifications.length === 0 ? '<tr><td colspan="4" style="text-align: center; padding: 2rem;">No notifications received yet.</td></tr>' : ''}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'inbox')}
        `;
    }

    window.viewInboxDetails = async (id) => {
        const n = window.itemStore['inbox_notif_' + id];

        // Mark as seen on server
        if (!n.is_seen) {
            await apiFetch(`/api/admin/notifications/${id}/seen`, { method: 'POST' });
            n.is_seen = true; // Update local state
            updateBadges();
        }

        openModal(translations.view_details, `
            <div style="padding: 1rem;">
                <h3 style="color: var(--accent-primary); margin-bottom: 1rem;">${n.title}</h3>
                <p style="font-size: 0.9rem; color: var(--text-dim); margin-bottom: 1rem;">
                    <strong>Sent:</strong> ${new Date(n.sent_at).toLocaleString()} | <strong>Target:</strong> ${n.target}
                </p>
                <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border); line-height: 1.6;">
                    ${n.message}
                </div>
            </div>
        `);
    };

    window.deleteReceivedNotification = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/notifications/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Message has been removed from your inbox.', 'success');
                    renderInbox();
                    updateBadges();
                } else {
                    const error = await res.json();
                    Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
                }
            }
        }
    };

    async function renderPricing(page = 1) {
        let url = `/api/admin/coupons?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

        const res = await apiFetch(url);
        if (!res) return;
        const result = await res.json();
        const coupons = result.data;

        coupons.forEach(c => { window.itemStore['coupon_' + c.id] = c; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.pricing}</h1>
                <button onclick="editCoupon()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

            ${renderFilterControls('pricing', ['search'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>Code</th><th>Value</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${coupons.map(c => `
                            <tr>
                                <td><code>${c.code}</code></td><td>${c.value}${c.type === 'percentage' ? '%' : ''}</td>
                                <td><span class="badge ${c.is_active ? 'badge-success' : 'badge-danger'}">${c.is_active ? 'Active' : 'Inactive'}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="toggleCoupon(${c.id})" class="btn-icon"><i class="fas fa-eye"></i></button>
                                        <button onclick="editCoupon(${c.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteCoupon(${c.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'pricing')}
        `;
        attachFilterListeners('pricing');
    }

    async function renderContent(page = 1) {
        let url = `/api/admin/content?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

        const res = await apiFetch(url);
        if (!res) return;
        const result = await res.json();
        const pages = result.data;

        pages.forEach(p => { window.itemStore['page_' + p.id] = p; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.content}</h1>
                <button onclick="editPage()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

            ${renderFilterControls('content', ['search'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>Title</th><th>Slug</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${pages.map(p => `
                            <tr>
                                <td>${p.title}</td><td><code>/${p.slug}</code></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editPage(${p.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deletePage(${p.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'content')}
        `;
        attachFilterListeners('content');
    }

    async function renderHealthTips(page = 1) {
        let url = `/api/admin/health-tips?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

        const res = await apiFetch(url);
        if (!res) return;
        const result = await res.json();
        const tips = Array.isArray(result) ? result : (result.data || []);

        tips.forEach(t => { window.itemStore['tip_' + t.id] = t; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.health_tips || 'Health Tips'}</h1>
                <button onclick="editHealthTip()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

            ${renderFilterControls('healthtips', ['search'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>Title (AR)</th><th>Title (EN)</th><th>Color</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${tips.map(t => `
                            <tr>
                                <td>${t.title_ar}</td>
                                <td>${t.title_en}</td>
                                <td><span style="display: inline-block; width: 20px; height: 20px; border-radius: 4px; background: ${t.color}; vertical-align: middle; margin-right: 5px;"></span> ${t.color}</td>
                                <td><span class="badge ${t.is_active ? 'badge-success' : 'badge-warning'}">${t.is_active ? 'Active' : 'Inactive'}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editHealthTip(${t.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteHealthTip(${t.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                        ${tips.length === 0 ? '<tr><td colspan="5" style="text-align: center; padding: 2rem;">No health tips found.</td></tr>' : ''}
                    </tbody>
                </table>
            </div>
        `;
        attachFilterListeners('healthtips');
    }

    async function renderServices(page = 1) {
        if (!window.specialtiesList) {
            const sr = await apiFetch('/api/admin/specialties');
            const sresult = await sr.json();
            window.specialtiesList = sresult.data || sresult;
        }

        let url = `/api/admin/services?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        if (currentFilters.specialty_id) url += `&specialty_id=${currentFilters.specialty_id}`;

        const res = await apiFetch(url);
        if (!res) return;
        const result = await res.json();
        const services = result.data || [];

        services.forEach(s => { window.itemStore['service_' + s.id] = s; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.services || 'Services'}</h1>
                <button onclick="editService()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

            ${renderFilterControls('services', ['search'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>Name (AR)</th><th>Name (EN)</th><th>Specialty</th><th>Price</th><th>Duration</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${services.map(s => `
                            <tr>
                                <td>${s.name_ar}</td><td>${s.name_en}</td>
                                <td><span class="badge">${s.specialty ? s.specialty.name_en : '---'}</span></td>
                                <td>$${s.base_price}</td>
                                <td>${s.duration || '---'}</td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editService(${s.id})" class="btn-icon"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteService(${s.id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                        ${services.length === 0 ? '<tr><td colspan="6" style="text-align: center; padding: 2rem;">No services found.</td></tr>' : ''}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'services')}
        `;
        attachFilterListeners('services');
    }

    async function renderMarketing(page = 1) {
        let url = `/api/admin/notifications?page=${page}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

        const res = await apiFetch(url);
        if (!res || !res.ok) {
            viewContent.innerHTML = `<div class="error-msg">Failed to load data.</div>`;
            return;
        }
        const result = await res.json();
        const notifications = result.data;

        notifications.forEach(n => { window.itemStore['notif_' + n.id] = n; });

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.marketing}</h1>
                <button onclick="editNotification()" class="btn-icon" style="background: var(--accent-primary); color: white;"><i class="fas fa-plus"></i> ${translations.add}</button>
            </div>

            ${renderFilterControls('marketing', ['search'])}

            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>${translations.title}</th><th>${translations.target}</th><th>Status</th><th>${translations.actions}</th></tr>
                    </thead>
                    <tbody>
                        ${notifications.map(n => `
                            <tr>
                                <td>${n.title}</td><td>${n.target}</td>
                                <td><span class="badge ${n.status === 'sent' ? 'badge-success' : 'badge-pending'}">${n.status || 'Draft'}</span></td>
                                <td>
                                    <div class="action-buttons">
                                        ${n.status !== 'sent' ? `
                                            <button onclick="sendNotification(${n.id})" class="btn-icon" title="Send Now"><i class="fas fa-paper-plane"></i></button>
                                            <button onclick="editNotification(${n.id})" class="btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
                                        ` : '---'}
                                        <button onclick="deleteNotification(${n.id})" class="btn-icon" style="color: var(--danger)" title="Delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ${renderPagination(result, 'marketing')}
        `;
        attachFilterListeners('marketing');
    }

    // Marketing Actions
    window.editNotification = (id = null) => {
        const notif = id ? window.itemStore['notif_' + id] : null;
        const title = notif ? translations.edit_notification : translations.add_notification;
        openModal(title, `
            <div class="form-group"><label>${translations.title}</label><input type="text" id="notif-title" value="${notif?.title || ''}"></div>
            <div class="form-group"><label>${translations.message}</label><textarea id="notif-message">${notif?.message || ''}</textarea></div>
            <div class="form-group"><label>${translations.target}</label>
                <select id="notif-target">
                    <option value="all" ${notif?.target === 'all' ? 'selected' : ''}>All</option>
                    <option value="users" ${notif?.target === 'users' ? 'selected' : ''}>Users</option>
                    <option value="providers" ${notif?.target === 'providers' ? 'selected' : ''}>Providers</option>
                </select>
            </div>
            <button class="btn-primary" onclick="saveNotification(${notif?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveNotification = async (id = null) => {
        clearValidationErrors();
        const payload = {
            title: document.getElementById('notif-title').value,
            message: document.getElementById('notif-message').value,
            target: document.getElementById('notif-target').value
        };
        const endpoint = id ? `/api/admin/notifications/${id}` : '/api/admin/notifications';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res) {
            if (res.ok) {
                closeModal();
                navigate('marketing');
            } else if (res.status === 422) {
                const data = await res.json();
                displayValidationErrors(data.errors);
            } else {
                const error = await res.json();
                Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
            }
        }
    };

    window.deleteNotification = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/notifications/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Notification has been deleted.', 'success');
                    navigate('marketing');
                } else {
                    const error = await res.json();
                    Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
                }
            }
        }
    };

    window.sendNotification = async (id) => {
        const res = await apiFetch(`/api/admin/notifications/${id}/send`, { method: 'POST' });
        if (res && res.ok) {
            Swal.fire('Sent!', 'Notification has been broadcasted successfully.', 'success');
            navigate('marketing');
            updateBadges();
        }
    };

    // User CRUD
    window.editUser = (id = null) => {
        const user = id ? window.itemStore['user_' + id] : null;
        const title = user ? translations.edit_user : translations.add_user;
        openModal(title, `
            <div class="form-group"><label>${translations.name}</label><input type="text" id="u-name" value="${user?.name || ''}"></div>
            <div class="form-group"><label>${translations.phone}</label><input type="text" id="u-phone" value="${user?.phone || ''}"></div>
            <div class="form-group"><label>${translations.role}</label>
                <select id="u-role">
                    <option value="user" ${user?.role === 'user' ? 'selected' : ''}>User</option>
                    <option value="provider" ${user?.role === 'provider' ? 'selected' : ''}>Provider</option>
                    <option value="employee" ${user?.role === 'employee' ? 'selected' : ''}>Employee</option>
                    <option value="accountant" ${user?.role === 'accountant' ? 'selected' : ''}>Accountant</option>
                    <option value="admin" ${user?.role === 'admin' ? 'selected' : ''}>Admin</option>
                </select>
            </div>
            <div class="form-group"><label>Password ${user ? '(Leave blank to keep)' : ''}</label><input type="password" id="u-password"></div>
            <button class="btn-primary" onclick="saveUser(${user?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveUser = async (id = null) => {
        clearValidationErrors();
        const payload = {
            name: document.getElementById('u-name').value,
            phone: document.getElementById('u-phone').value,
            role: document.getElementById('u-role').value,
            password: document.getElementById('u-password').value
        };
        if (!id) payload.password_confirmation = payload.password;

        const endpoint = id ? `/api/admin/users/${id}` : '/api/register';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res) {
            if (res.ok) {
                closeModal();
                navigate('users');
            } else if (res.status === 422) {
                const data = await res.json();
                displayValidationErrors(data.errors);
            } else {
                const error = await res.json();
                Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
            }
        }
    };

    window.deleteUser = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/users/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'User has been deleted.', 'success');
                    navigate('users');
                } else {
                    const error = await res.json();
                    Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
                }
            }
        }
    };



    // Department CRUD
    window.editDepartment = (id = null) => {
        const dept = id ? window.itemStore['dept_' + id] : null;
        const title = dept ? translations.edit_department : translations.add_department;
        openModal(title, `
            <div class="form-group"><label>Name (AR)</label><input type="text" id="d-name-ar" value="${dept?.name_ar || ''}"></div>
            <div class="form-group"><label>Name (EN)</label><input type="text" id="d-name-en" value="${dept?.name_en || ''}"></div>
            <button class="btn-primary" onclick="saveDepartment(${id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveDepartment = async (id = null) => {
        clearValidationErrors();
        const payload = {
            name_ar: document.getElementById('d-name-ar').value,
            name_en: document.getElementById('d-name-en').value
        };
        const endpoint = id ? `/api/admin/departments/${id}` : '/api/admin/departments';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res) {
            if (res.ok) {
                closeModal();
                renderDepartments();
            } else if (res.status === 422) {
                const data = await res.json();
                displayValidationErrors(data.errors);
            } else {
                const error = await res.json();
                Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
            }
        }
    };

    window.deleteDepartment = async (id) => {
        const dept = window.itemStore['dept_' + id];
        const hasSpecialties = dept?.specialties_count > 0;

        const result = await Swal.fire({
            title: hasSpecialties ? translations.confirm_delete_cascade : translations.confirm_delete,
            text: hasSpecialties ? "سيتم حذف جميع التخصصات المرتبطة بهذا القسم ولن تتمكن من استعادتها!" : "لن تتمكن من استعادة هذا!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete,
            cancelButtonText: translations.cancel
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/departments/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Department has been deleted.', 'success');
                    renderDepartments();
                } else {
                    const error = await res.json();
                    Swal.fire({
                        title: translations.cannot_delete || 'Cannot Delete',
                        text: translations.dept_has_users || 'Cannot delete department because there are users associated with it.',
                        icon: 'error',
                        confirmButtonText: translations.ok || 'OK'
                    });
                }
            }
        }
    };

    // Specialty CRUD
    window.editSpecialty = async (id = null) => {
        const spec = id ? window.itemStore['spec_' + id] : null;
        const title = spec ? translations.edit_specialty : translations.add_specialty;

        // Fetch departments (handling pagination)
        const res = await apiFetch('/api/admin/departments');
        const result = await res.json();
        const depts = result.data || result; // Handle both paginated and non-paginated

        openModal(title, `
            <div class="form-group"><label>Name (AR)</label><input type="text" id="s-name-ar" value="${spec?.name_ar || ''}"></div>
            <div class="form-group"><label>Name (EN)</label><input type="text" id="s-name-en" value="${spec?.name_en || ''}"></div>
            <div class="form-group"><label>Department</label>
                <select id="s-dept">
                    ${depts.map(d => `<option value="${d.id}" ${spec?.department_id == d.id ? 'selected' : ''}>${d.name_en || d.name}</option>`).join('')}
                </select>
            </div>
            <button class="btn-primary" onclick="saveSpecialty(${id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveSpecialty = async (id = null) => {
        clearValidationErrors();
        const payload = {
            name_ar: document.getElementById('s-name-ar').value,
            name_en: document.getElementById('s-name-en').value,
            department_id: document.getElementById('s-dept').value
        };
        const endpoint = id ? `/api/admin/specialties/${id}` : '/api/admin/specialties';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res) {
            if (res.ok) {
                closeModal();
                renderSpecialties();
            } else if (res.status === 422) {
                const data = await res.json();
                displayValidationErrors(data.errors);
            } else {
                const error = await res.json();
                Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
            }
        }
    };

    window.deleteSpecialty = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/specialties/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Specialty has been deleted.', 'success');
                    renderSpecialties();
                } else {
                    const error = await res.json();
                    Swal.fire({
                        title: translations.cannot_delete || 'Cannot Delete',
                        text: translations.spec_has_users || 'Cannot delete specialty because there are users associated with it.',
                        icon: 'error',
                        confirmButtonText: translations.ok || 'OK'
                    });
                }
            }
        }
    };

    // Schedule CRUD
    window.deleteSchedule = async (id, providerId = null) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/schedules/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Schedule has been deleted.', 'success');
                    if (providerId) {
                        const page = 1;
                        const res = await apiFetch(`/api/admin/schedules?page=${page}`);
                        if (res) {
                            const result = await res.json();
                            const providers = result.data;
                            providers.forEach(p => { window.itemStore['provider_sched_' + p.id] = p; });
                            renderSchedules(page);
                            viewProviderSchedules(providerId);
                        }
                    } else {
                        navigate('schedules');
                    }
                } else {
                    const error = await res.json();
                    Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
                }
            }
        }
    };

    window.viewProviderSchedules = (id) => {
        const provider = window.itemStore['provider_sched_' + id];
        if (!provider) return;

        const user = provider.user || { name: 'Unknown', phone: '---' };
        const schedules = provider.schedules || [];

        const scheduleRows = schedules.map(s => `
            <tr>
                <td>${s.day}</td>
                <td>${s.start_time} - ${s.end_time}</td>
                <td>
                     <button onclick="deleteSchedule(${s.id}, ${id})" class="btn-icon" style="color: var(--danger)"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `).join('');

        openModal(translations.view_details, `
            <div style="text-align: ${document.dir === 'rtl' ? 'right' : 'left'}">
                <h3 style="margin-bottom: 1rem; color: var(--accent-primary); border-bottom: 1px solid var(--glass-border); padding-bottom: 0.5rem;">
                    ${translations.provider_info}
                </h3>
                <div class="info-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div><strong>${translations.name}:</strong> ${user.name}</div>
                    <div><strong>${translations.phone}:</strong> ${user.phone}</div>
                </div>
                
                <h3 style="margin-bottom: 1rem; color: var(--accent-primary); border-bottom: 1px solid var(--glass-border); padding-bottom: 0.5rem;">
                    ${translations.schedules}
                </h3>
                <div class="data-table-container" style="box-shadow: none; border: 1px solid var(--glass-border);">
                    <table>
                        <thead>
                            <tr>
                                <th>${translations.day}</th>
                                <th>${translations.time}</th>
                                <th>${translations.actions}</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${scheduleRows.length ? scheduleRows : '<tr><td colspan="3" style="text-align:center">No schedules found</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `);
    };

    // Coupon CRUD
    window.editCoupon = (id = null) => {
        const coupon = id ? window.itemStore['coupon_' + id] : null;
        const title = coupon ? translations.edit_coupon : translations.add_coupon;
        openModal(title, `
            <div class="form-group"><label>${translations.code}</label><input type="text" id="c-code" value="${coupon?.code || ''}"></div>
            <div class="form-group"><label>${translations.type}</label>
                <select id="c-type">
                    <option value="percentage" ${coupon?.type === 'percentage' ? 'selected' : ''}>Percentage</option>
                    <option value="fixed" ${coupon?.type === 'fixed' ? 'selected' : ''}>Fixed</option>
                </select>
            </div>
            <div class="form-group"><label>${translations.value}</label><input type="number" id="c-value" value="${coupon?.value || ''}"></div>
            <button class="btn-primary" onclick="saveCoupon(${coupon?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveCoupon = async (id = null) => {
        clearValidationErrors();
        const payload = {
            code: document.getElementById('c-code').value,
            type: document.getElementById('c-type').value,
            value: document.getElementById('c-value').value
        };
        const endpoint = id ? `/api/admin/coupons/${id}` : '/api/admin/coupons';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res) {
            if (res.ok) {
                closeModal();
                navigate('pricing');
            } else if (res.status === 422) {
                const data = await res.json();
                displayValidationErrors(data.errors);
            } else {
                const error = await res.json();
                Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
            }
        }
    };

    window.toggleCoupon = async (id) => {
        const res = await apiFetch(`/api/admin/coupons/${id}/toggle`, { method: 'POST' });
        if (res && res.ok) navigate('pricing');
    };

    window.deleteCoupon = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/coupons/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Coupon has been deleted.', 'success');
                    navigate('pricing');
                } else {
                    const error = await res.json();
                    Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
                }
            }
        }
    };

    // Page CRUD
    window.editPage = (id = null) => {
        const page = id ? window.itemStore['page_' + id] : null;
        const title = page ? translations.edit_page : translations.add_page;
        openModal(title, `
            <div class="form-group"><label>${translations.title}</label><input type="text" id="p-title" value="${page?.title || ''}"></div>
            <div class="form-group"><label>${translations.content_body}</label><textarea id="p-content" style="height: 200px;">${page?.content || ''}</textarea></div>
            <button class="btn-primary" onclick="savePage(${page?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.savePage = async (id = null) => {
        clearValidationErrors();
        const payload = {
            title: document.getElementById('p-title').value,
            content: document.getElementById('p-content').value
        };
        const endpoint = id ? `/api/admin/content/${id}` : '/api/admin/content';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });

        if (res) {
            if (res.ok) {
                closeModal();
                navigate('content');
            } else if (res.status === 422) {
                const data = await res.json();
                displayValidationErrors(data.errors);
            } else {
                const error = await res.json();
                Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
            }
        }
    };

    window.deletePage = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: translations.delete
        });

        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/content/${id}`, { method: 'DELETE' });
            if (res) {
                if (res.ok) {
                    Swal.fire('Deleted!', 'Page has been deleted.', 'success');
                    navigate('content');
                } else {
                    const error = await res.json();
                    Swal.fire('Error!', error.message || 'Something went wrong.', 'error');
                }
            }
        }
    };

    // Health Tip CRUD
    window.editHealthTip = (id = null) => {
        const t = id ? window.itemStore['tip_' + id] : { title_ar: '', title_en: '', content_ar: '', content_en: '', color: '#10b981', is_active: true };
        openModal(id ? 'Edit Health Tip' : 'Add Health Tip', `
            <div class="form-group"><label>Title (AR)</label><input type="text" id="t-title_ar" value="${t.title_ar}"></div>
            <div class="form-group"><label>Title (EN)</label><input type="text" id="t-title_en" value="${t.title_en}"></div>
            <div class="form-group"><label>Content (AR)</label><textarea id="t-content_ar" style="min-height: 80px;">${t.content_ar}</textarea></div>
            <div class="form-group"><label>Content (EN)</label><textarea id="t-content_en" style="min-height: 80px;">${t.content_en}</textarea></div>
            <div class="form-group"><label>Color</label><input type="color" id="t-color" value="${t.color}" style="height: 40px;"></div>
            <div class="form-group"><label>Status</label>
                <select id="t-is_active">
                    <option value="1" ${t.is_active ? 'selected' : ''}>Active</option>
                    <option value="0" ${!t.is_active ? 'selected' : ''}>Inactive</option>
                </select>
            </div>
            <button class="btn-primary" onclick="saveHealthTip(${id})">${translations.save}</button>
        `);
    };

    window.saveHealthTip = async (id = null) => {
        const payload = {
            title_ar: document.getElementById('t-title_ar').value,
            title_en: document.getElementById('t-title_en').value,
            content_ar: document.getElementById('t-content_ar').value,
            content_en: document.getElementById('t-content_en').value,
            color: document.getElementById('t-color').value,
            is_active: document.getElementById('t-is_active').value == '1'
        };
        const endpoint = id ? `/api/admin/health-tips/${id}` : '/api/admin/health-tips';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) {
            closeModal();
            navigate('healthtips');
            Swal.fire('Saved!', '', 'success');
        }
    };

    window.deleteHealthTip = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: translations.delete
        });
        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/health-tips/${id}`, { method: 'DELETE' });
            if (res && res.ok) {
                navigate('healthtips');
                Swal.fire('Deleted!', '', 'success');
            }
        }
    };

    // Service CRUD
    window.editService = async (id = null) => {
        const s = id ? window.itemStore['service_' + id] : { name_ar: '', name_en: '', description_ar: '', description_en: '', base_price: 0, duration: '', specialty_id: '', notes: [], includes: [], icon: '' };

        if (!window.specialtiesList) {
            const sr = await apiFetch('/api/admin/specialties');
            const sresult = await sr.json();
            window.specialtiesList = sresult.data || sresult;
        }

        const notesStr = Array.isArray(s.notes) ? s.notes.join('\n') : '';
        const includesStr = Array.isArray(s.includes) ? s.includes.join('\n') : '';

        openModal(id ? 'Edit Service' : 'Add Service', `
            <div class="form-group"><label>Name (AR)</label><input type="text" id="ser-name_ar" value="${s.name_ar}"></div>
            <div class="form-group"><label>Name (EN)</label><input type="text" id="ser-name_en" value="${s.name_en}"></div>
            <div class="form-group"><label>Specialty</label>
                <select id="ser-specialty_id">
                    <option value="">Select Specialty</option>
                    ${window.specialtiesList.map(sp => `<option value="${sp.id}" ${sp.id == s.specialty_id ? 'selected' : ''}>${sp.name_en}</option>`).join('')}
                </select>
            </div>
            <div class="form-group"><label>Base Price</label><input type="number" step="0.01" id="ser-base_price" value="${s.base_price}"></div>
            <div class="form-group"><label>Duration</label><input type="text" id="ser-duration" value="${s.duration || ''}"></div>
            <div class="form-group"><label>Icon (FA class)</label><input type="text" id="ser-icon" value="${s.icon || ''}"></div>
            <div class="form-group"><label>Description (AR)</label><textarea id="ser-description_ar">${s.description_ar || ''}</textarea></div>
            <div class="form-group"><label>Description (EN)</label><textarea id="ser-description_en">${s.description_en || ''}</textarea></div>
            <div class="form-group"><label>Notes (One per line)</label><textarea id="ser-notes">${notesStr}</textarea></div>
            <div class="form-group"><label>Includes (One per line)</label><textarea id="ser-includes">${includesStr}</textarea></div>
            <button class="btn-primary" onclick="saveService(${id})">${translations.save}</button>
        `);
    };

    window.saveService = async (id = null) => {
        const payload = {
            name_ar: document.getElementById('ser-name_ar').value,
            name_en: document.getElementById('ser-name_en').value,
            specialty_id: document.getElementById('ser-specialty_id').value,
            base_price: document.getElementById('ser-base_price').value,
            duration: document.getElementById('ser-duration').value,
            icon: document.getElementById('ser-icon').value,
            description_ar: document.getElementById('ser-description_ar').value,
            description_en: document.getElementById('ser-description_en').value,
            notes: document.getElementById('ser-notes').value.split('\n').filter(l => l.trim() !== ''),
            includes: document.getElementById('ser-includes').value.split('\n').filter(l => l.trim() !== '')
        };
        const endpoint = id ? `/api/admin/services/${id}` : '/api/admin/services';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) {
            closeModal();
            navigate('services');
            Swal.fire('Saved!', '', 'success');
        }
    };

    window.deleteService = async (id) => {
        const result = await Swal.fire({
            title: translations.confirm_delete,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: translations.delete
        });
        if (result.isConfirmed) {
            const res = await apiFetch(`/api/admin/services/${id}`, { method: 'DELETE' });
            if (res && res.ok) {
                navigate('services');
                Swal.fire('Deleted!', '', 'success');
            }
        }
    };

    // Payout & Provider Actions
    window.updatePayoutStatus = async (id, status) => {
        const res = await apiFetch(`/api/admin/payouts/${id}/status`, {
            method: 'POST',
            body: JSON.stringify({ status }),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) navigate('payouts');
    };

    window.verifyProvider = async (id, status) => {
        const res = await apiFetch(`/api/admin/providers/${id}/verify`, {
            method: 'POST',
            body: JSON.stringify({ status }),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) navigate('providers');
    };


    window.logout = () => {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('admin_user');
        window.location.href = '/admin/login';
    };

    // UI Listeners
    navItems.forEach(item => {
        item.addEventListener('click', (e) => {
            e.preventDefault();
            navigate(item.dataset.view);
        });
    });

    // Init
    if (token) {
        const adminNameEl = document.getElementById('admin-name');
        if (adminNameEl) {
            adminNameEl.innerText = JSON.parse(localStorage.getItem('admin_user') || '{}').name || 'Admin';
        }
        loadTranslations(currentLocale).then(() => {
            updateBadges();
            // Poll for notifications every 30 seconds
            setInterval(updateBadges, 30000);
            navigate('overview');
        });
    }
});

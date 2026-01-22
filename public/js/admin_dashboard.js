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
        pricing: renderCoupons,
        payments: () => renderPlaceholder(translations.payments, '💳'),
        reports: () => renderPlaceholder(translations.reports, '📈'),
        content: renderContent,
        security: renderSecurity,
        marketing: renderMarketing
    };

    function navigate(view) {
        navItems.forEach(item => {
            item.classList.toggle('active', item.dataset.view === view);
        });

        viewContent.innerHTML = '<div class="loading-spinner"></div>';
        if (activeChart) activeChart.destroy();

        if (routes[view]) {
            routes[view]();
        }
    }

    async function renderSecurity() {
        viewContent.innerHTML = `
            <h1 class="view-title">${translations.security}</h1>
            <div class="stats-grid">
                <div class="stat-card"><h3>Backup Status</h3><p style="color: var(--success)">Healthy (Daily)</p></div>
                <div class="stat-card"><h3>Last Backup</h3><p>Today, 00:00 AM</p></div>
            </div>
            <div class="stat-card" style="margin-top: 2rem;">
                <button class="btn-primary">Generate Instant Backup</button>
            </div>
        `;
    }

    function renderPlaceholder(title, icon) {
        viewContent.innerHTML = `
            <div style="text-align: center; padding: 4rem;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">${icon}</div>
                <h1>${title}</h1>
                <p style="color: var(--text-dim); margin-top: 1rem;">This module is under development and will be available soon.</p>
            </div>
        `;
    }

    // View Renderers
    async function renderOverview() {
        const res = await apiFetch('/api/admin/stats');
        if (!res) return;
        const data = await res.json();

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.stats_overview}</h1>
            <div class="stats-grid">
                <div class="stat-card"><h3>${translations.total_users}</h3><p>${data.total_users || 0}</p></div>
                <div class="stat-card"><h3>${translations.total_providers}</h3><p>${data.total_providers || 0}</p></div>
                <div class="stat-card"><h3>${translations.pending_verifications}</h3><p style="color: var(--accent-primary)">${data.pending_verifications || 0}</p></div>
                <div class="stat-card"><h3>${translations.total_orders}</h3><p>${data.total_orders || 0}</p></div>
            </div>
            <div class="chart-container">
                <canvas id="mainChart"></canvas>
            </div>
        `;

        const ctx = document.getElementById('mainChart').getContext('2d');
        activeChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [translations.users, translations.providers, translations.orders],
                datasets: [{
                    label: translations.stats_overview,
                    data: [data.total_users || 0, data.total_providers || 0, data.total_orders || 0],
                    backgroundColor: ['#10b981', '#3b82f6', '#f59e0b'],
                    borderRadius: 8
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });
    }

    async function renderUsers() {
        const res = await apiFetch('/api/admin/users');
        if (!res) return;
        const users = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.users}</h1>
                <button onclick="editUser()" class="btn-icon" style="background: var(--accent-primary); color: white;">➕ ${translations.add}</button>
            </div>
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
                                    <button onclick='editUser(${JSON.stringify(u)})' class="btn-icon">✏️</button>
                                    <button onclick="deleteUser(${u.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderDepartments() {
        const res = await apiFetch('/api/admin/departments');
        if (!res) return;
        const depts = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.departments}</h1>
                <button onclick="editDepartment()" class="btn-icon" style="background: var(--accent-primary); color: white;">➕ ${translations.add}</button>
            </div>
            <div class="data-table-container">
                <table>
                    <thead><tr><th>${translations.name}</th><th>${translations.actions}</th></tr></thead>
                    <tbody>
                        ${depts.map(d => `
                            <tr>
                                <td>${d.name}</td>
                                <td>
                                    <button onclick='editDepartment(${JSON.stringify(d)})' class="btn-icon">✏️</button>
                                    <button onclick="deleteDepartment(${d.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderSpecialties() {
        const res = await apiFetch('/api/admin/specialties');
        if (!res) return;
        const specialties = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.specialties}</h1>
                <button onclick="editSpecialty()" class="btn-icon" style="background: var(--accent-primary); color: white;">➕ ${translations.add}</button>
            </div>
            <div class="data-table-container">
                <table>
                    <thead><tr><th>${translations.name} (AR)</th><th>${translations.name} (EN)</th><th>Dept</th><th>${translations.actions}</th></tr></thead>
                    <tbody>
                        ${specialties.map(s => `
                            <tr>
                                <td>${s.name_ar}</td><td>${s.name_en}</td>
                                <td><span class="badge">${s.department ? s.department.name : '---'}</span></td>
                                <td>
                                    <button onclick='editSpecialty(${JSON.stringify(s)})' class="btn-icon">✏️</button>
                                    <button onclick="deleteSpecialty(${s.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderSchedules() {
        const res = await apiFetch('/api/admin/schedules');
        if (!res) return;
        const schedules = await res.json();

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.schedules}</h1>
            <div class="data-table-container">
                <table>
                    <thead><tr><th>Provider</th><th>${translations.day}</th><th>Time</th><th>${translations.actions}</th></tr></thead>
                    <tbody>
                        ${schedules.map(s => `
                            <tr>
                                <td>${s.provider ? s.provider.user.name : '---'}</td>
                                <td>${s.day}</td><td>${s.start_time} - ${s.end_time}</td>
                                <td>
                                    <button onclick="deleteSchedule(${s.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderProviders() {
        const res = await apiFetch('/api/admin/providers');
        if (!res) return;
        const providers = await res.json();

        viewContent.innerHTML = `
            <h1 class="view-title">${translations.providers}</h1>
            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>${translations.name}</th><th>${translations.type}</th><th>${translations.status}</th><th>${translations.actions}</th></tr>
                    </thead>
                    <tbody>
                        ${providers.map(p => `
                            <tr>
                                <td>${p.user.name}</td><td>${p.provider_type}</td>
                                <td><span class="badge ${p.verification_status === 'approved' ? 'badge-success' : 'badge-pending'}">${p.verification_status}</span></td>
                                <td>
                                    ${p.verification_status === 'pending' ? `
                                        <button onclick="verifyProvider(${p.id}, 'approved')" class="btn-icon">✅</button>
                                        <button onclick="verifyProvider(${p.id}, 'rejected')" class="btn-icon">❌</button>
                                    ` : '---'}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderOrders() {
        viewContent.innerHTML = `
            <h1 class="view-title">${translations.orders}</h1>
            <div class="chart-container" style="height: 300px;"><canvas id="orderChart"></canvas></div>
            <div class="stat-card" style="margin-top: 2rem;"><p>Detailed order listings with filters coming soon...</p></div>
        `;
        const ctx = document.getElementById('orderChart').getContext('2d');
        activeChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Pending', 'Cancelled'],
                datasets: [{
                    data: [12, 19, 3],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
                }]
            }
        });
    }

    async function renderPayouts() {
        const res = await apiFetch('/api/admin/payouts');
        if (!res) return;
        const payouts = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.payouts}</h1>
            </div>
            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>Provider</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        ${payouts.map(p => `
                            <tr>
                                <td>${p.provider.user.name}</td><td>${p.amount}</td>
                                <td><span class="badge ${p.status === 'paid' ? 'badge-success' : 'badge-pending'}">${p.status}</span></td>
                                <td>
                                    ${p.status === 'pending' ? `
                                        <button onclick="updatePayoutStatus(${p.id}, 'paid')" class="btn-icon">✅</button>
                                        <button onclick="updatePayoutStatus(${p.id}, 'rejected')" class="btn-icon">❌</button>
                                    ` : '---'}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderCoupons() {
        const res = await apiFetch('/api/admin/coupons');
        if (!res) return;
        const coupons = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.pricing}</h1>
                <button onclick="editCoupon()" class="btn-icon" style="background: var(--accent-primary); color: white;">➕ ${translations.add}</button>
            </div>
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
                                    <button onclick="toggleCoupon(${c.id})" class="btn-icon">👁️</button>
                                    <button onclick='editCoupon(${JSON.stringify(c)})' class="btn-icon">✏️</button>
                                    <button onclick="deleteCoupon(${c.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderContent() {
        const res = await apiFetch('/api/admin/content');
        if (!res) return;
        const pages = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.content}</h1>
                <button onclick="editPage()" class="btn-icon" style="background: var(--accent-primary); color: white;">➕ ${translations.add}</button>
            </div>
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
                                    <button onclick='editPage(${JSON.stringify(p)})' class="btn-icon">✏️</button>
                                    <button onclick="deletePage(${p.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    async function renderMarketing() {
        const res = await apiFetch('/api/admin/notifications');
        if (!res) return;
        const notifications = await res.json();

        viewContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 class="view-title">${translations.marketing}</h1>
                <button onclick="editNotification()" class="btn-icon" style="background: var(--accent-primary); color: white;">➕ ${translations.add}</button>
            </div>
            <div class="data-table-container">
                <table>
                    <thead>
                        <tr><th>${translations.title}</th><th>${translations.target}</th><th>Status</th><th>${translations.actions}</th></tr>
                    </thead>
                    <tbody>
                        ${notifications.map(n => `
                            <tr>
                                <td>${n.title}</td><td>${n.target}</td>
                                <td><span class="badge ${n.sent_at ? 'badge-success' : 'badge-pending'}">${n.sent_at ? 'Sent' : 'Draft'}</span></td>
                                <td>
                                    ${!n.sent_at ? `
                                        <button onclick="sendNotification(${n.id})" class="btn-icon">🚀</button>
                                        <button onclick='editNotification(${JSON.stringify(n)})' class="btn-icon">✏️</button>
                                    ` : '---'}
                                    <button onclick="deleteNotification(${n.id})" class="btn-icon" style="color: var(--danger)">🗑️</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    // Marketing Actions
    window.editNotification = (notif = null) => {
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
        if (res && res.ok) { closeModal(); navigate('marketing'); }
    };

    window.deleteNotification = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/notifications/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('marketing');
    };

    window.sendNotification = async (id) => {
        const res = await apiFetch(`/api/admin/notifications/${id}/send`, { method: 'POST' });
        if (res && res.ok) navigate('marketing');
    };

    // User CRUD
    window.editUser = (user = null) => {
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
        if (res && res.ok) { closeModal(); navigate('users'); }
    };

    window.deleteUser = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/users/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('users');
    };

    // Department CRUD
    window.editDepartment = (dept = null) => {
        const title = dept ? translations.edit_department : translations.add_department;
        openModal(title, `
            <div class="form-group"><label>Name (AR)</label><input type="text" id="d-name-ar" value="${dept?.name_ar || ''}"></div>
            <div class="form-group"><label>Name (EN)</label><input type="text" id="d-name-en" value="${dept?.name_en || ''}"></div>
            <button class="btn-primary" onclick="saveDepartment(${dept?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveDepartment = async (id = null) => {
        const name_ar = document.getElementById('d-name-ar').value;
        const name_en = document.getElementById('d-name-en').value;
        const payload = {
            name: name_en, // Standard fallback
            name_ar,
            name_en
        };
        const endpoint = id ? `/api/admin/departments/${id}` : '/api/admin/departments';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) { closeModal(); navigate('departments'); }
    };

    window.deleteDepartment = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/departments/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('departments');
    };

    // Specialty CRUD
    window.editSpecialty = async (spec = null) => {
        const res = await apiFetch('/api/admin/departments');
        const depts = await res.json();
        const title = spec ? translations.edit_specialty : translations.add_specialty;

        openModal(title, `
            <div class="form-group"><label>Name (AR)</label><input type="text" id="s-name-ar" value="${spec?.name_ar || ''}"></div>
            <div class="form-group"><label>Name (EN)</label><input type="text" id="s-name-en" value="${spec?.name_en || ''}"></div>
            <div class="form-group"><label>Department</label>
                <select id="s-dept">
                    ${depts.map(d => `<option value="${d.id}" ${spec?.department_id == d.id ? 'selected' : ''}>${d.name_en || d.name}</option>`).join('')}
                </select>
            </div>
            <button class="btn-primary" onclick="saveSpecialty(${spec?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.saveSpecialty = async (id = null) => {
        const name_ar = document.getElementById('s-name-ar').value;
        const name_en = document.getElementById('s-name-en').value;
        const payload = {
            name: name_en,
            name_ar,
            name_en,
            department_id: document.getElementById('s-dept').value
        };
        const endpoint = id ? `/api/admin/specialties/${id}` : '/api/admin/specialties';
        const res = await apiFetch(endpoint, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
            headers: { 'Content-Type': 'application/json' }
        });
        if (res && res.ok) { closeModal(); navigate('specialties'); }
    };

    window.deleteSpecialty = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/specialties/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('specialties');
    };

    // Schedule CRUD
    window.deleteSchedule = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/schedules/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('schedules');
    };

    // Coupon CRUD
    window.editCoupon = (coupon = null) => {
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
        if (res && res.ok) { closeModal(); navigate('pricing'); }
    };

    window.toggleCoupon = async (id) => {
        const res = await apiFetch(`/api/admin/coupons/${id}/toggle`, { method: 'POST' });
        if (res && res.ok) navigate('pricing');
    };

    window.deleteCoupon = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/coupons/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('pricing');
    };

    // Page CRUD
    window.editPage = (page = null) => {
        const title = page ? translations.edit_page : translations.add_page;
        openModal(title, `
            <div class="form-group"><label>${translations.title}</label><input type="text" id="p-title" value="${page?.title || ''}"></div>
            <div class="form-group"><label>${translations.content_body}</label><textarea id="p-content" style="height: 200px;">${page?.content || ''}</textarea></div>
            <button class="btn-primary" onclick="savePage(${page?.id || 'null'})">${translations.save}</button>
        `);
    };

    window.savePage = async (id = null) => {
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
        if (res && res.ok) { closeModal(); navigate('content'); }
    };

    window.deletePage = async (id) => {
        if (!confirm(translations.confirm_delete)) return;
        const res = await apiFetch(`/api/admin/content/${id}`, { method: 'DELETE' });
        if (res && res.ok) navigate('content');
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
            navigate('overview');
        });
    }
});

document.addEventListener('DOMContentLoaded', function () {
    initUserList();
    initAdminTabs();
});

function initUserList() {
    const refreshBtn = document.getElementById('users-refresh-btn');
    const filterForm = document.getElementById('users-filter-form');
    const searchInput = document.getElementById('user-search');
    const roleSelect = document.getElementById('user-role-filter');
    const statusSelect = document.getElementById('user-status-filter');

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            loadUsersList();
        });
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();
            loadUsersList();
        });
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            loadUsersList();
        });
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', function () {
            loadUsersList();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            loadUsersList();
        });
    }

    loadUsersList();
}

function resolveUserAvatarSrc(profilePath) {
    const raw = String(profilePath || '').trim();
    if (!raw) {
        return '';
    }

    if (/^(https?:\/\/|\/|\.\.\/)/i.test(raw)) {
        return raw;
    }

    const cleaned = raw.replace(/^(\.\/|uploads\/)/i, '');
    return '../uploads/' + cleaned;
}

function showUserListAlert(message, type) {
    const alertType = type || 'error';
    const alertEl = document.getElementById('admin-alert');
    if (!alertEl) return;

    if (!message) {
        alertEl.textContent = '';
        alertEl.hidden = true;
        alertEl.removeAttribute('data-alert-type');
        return;
    }

    alertEl.textContent = message;
    alertEl.hidden = false;
    alertEl.setAttribute('data-alert-type', alertType);
}

function setUserListLoading(isLoading) {
    const loadingEl = document.getElementById('admin-loading');
    const refreshBtn = document.getElementById('users-refresh-btn');

    if (loadingEl) {
        loadingEl.hidden = !isLoading;
    }
    if (refreshBtn) {
        refreshBtn.disabled = Boolean(isLoading);
    }
}

function buildUsersEndpointUrl() {
    const searchInput = document.getElementById('user-search');
    const roleSelect = document.getElementById('user-role-filter');
    const statusSelect = document.getElementById('user-status-filter');

    const params = new URLSearchParams();

    if (searchInput && searchInput.value.trim() !== '') {
        params.set('search', searchInput.value.trim());
    }
    if (roleSelect && roleSelect.value && roleSelect.value !== 'all') {
        params.set('role', roleSelect.value);
    }
    if (statusSelect && statusSelect.value && statusSelect.value !== 'all') {
        params.set('status', statusSelect.value);
    }

    const queryString = params.toString();
    return '../index.php/api/admin/users' + (queryString ? '?' + queryString : '');
}

function createRoleSelectElement(userId, currentRole) {
    const select = document.createElement('select');
    select.setAttribute('data-role-select', '');
    select.setAttribute('data-user-id', String(userId));

    const roles = ['passenger', 'driver', 'dispatcher', 'admin'];
    const normalizedRole = String(currentRole || '').toLowerCase();

    roles.forEach(function (roleName) {
        const option = document.createElement('option');
        option.value = roleName;
        option.textContent = roleName.charAt(0).toUpperCase() + roleName.slice(1);
        if (normalizedRole === roleName) {
            option.selected = true;
        }
        select.appendChild(option);
    });

    return select;
}

function renderUsersRows(users) {
    const tbody = document.getElementById('users-table-body');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (!Array.isArray(users) || users.length === 0) {
        const emptyRow = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = 8;
        emptyCell.textContent = 'No users found.';
        emptyRow.appendChild(emptyCell);
        tbody.appendChild(emptyRow);
        return;
    }

    users.forEach(function (user) {
        const isActive = Number(user.is_active) === 1;
        const userId = String(user.id);
        const username = String(user.username || '');

        const row = document.createElement('tr');
        row.setAttribute('data-user-id', userId);
        row.setAttribute('data-username', username);

        const idCell = document.createElement('td');
        idCell.setAttribute('data-cell', 'id');
        idCell.textContent = userId;

        const profileCell = document.createElement('td');
        profileCell.setAttribute('data-cell', 'profile');
        const avatarSrc = resolveUserAvatarSrc(user.profile);
        if (avatarSrc) {
            const avatar = document.createElement('img');
            avatar.className = 'avatar';
            avatar.alt = username ? username + ' avatar' : 'User avatar';
            avatar.src = avatarSrc;
            avatar.addEventListener('error', function () {
                avatar.removeAttribute('src');
            });
            profileCell.appendChild(avatar);
        }

        const usernameCell = document.createElement('td');
        usernameCell.setAttribute('data-cell', 'username');
        usernameCell.textContent = username;

        const emailCell = document.createElement('td');
        emailCell.setAttribute('data-cell', 'email');
        emailCell.textContent = String(user.email || '');

        const phoneCell = document.createElement('td');
        phoneCell.setAttribute('data-cell', 'phone');
        phoneCell.textContent = String(user.phone || '');

        const roleCell = document.createElement('td');
        roleCell.setAttribute('data-cell', 'role');
        roleCell.textContent = String(user.role || '');

        const statusCell = document.createElement('td');
        statusCell.setAttribute('data-cell', 'status');
        const badge = document.createElement('span');
        badge.className = 'status-badge ' + (isActive ? 'is-active' : 'is-inactive');
        badge.textContent = isActive ? 'Active' : 'Inactive';
        statusCell.appendChild(badge);

        const actionsCell = document.createElement('td');
        actionsCell.setAttribute('data-cell', 'actions');

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'btn btn-outline btn-sm';
        toggleBtn.setAttribute('data-action', 'toggle-status');
        toggleBtn.setAttribute('data-user-id', userId);
        toggleBtn.textContent = isActive ? 'Deactivate' : 'Activate';

        const roleSelect = createRoleSelectElement(user.id, user.role);

        const updateRoleBtn = document.createElement('button');
        updateRoleBtn.type = 'button';
        updateRoleBtn.className = 'btn btn-primary btn-sm';
        updateRoleBtn.setAttribute('data-action', 'update-role');
        updateRoleBtn.setAttribute('data-user-id', userId);
        updateRoleBtn.textContent = 'Update Role';

        actionsCell.appendChild(toggleBtn);
        actionsCell.appendChild(roleSelect);
        actionsCell.appendChild(updateRoleBtn);

        row.appendChild(idCell);
        row.appendChild(profileCell);
        row.appendChild(usernameCell);
        row.appendChild(emailCell);
        row.appendChild(phoneCell);
        row.appendChild(roleCell);
        row.appendChild(statusCell);
        row.appendChild(actionsCell);

        tbody.appendChild(row);
    });
}

function loadUsersList() {
    setUserListLoading(true);
    showUserListAlert('', '');

    const xhttp = new XMLHttpRequest();
    xhttp.open('GET', buildUsersEndpointUrl(), true);

    xhttp.onload = function () {
        setUserListLoading(false);

        let parsed = null;
        try {
            parsed = JSON.parse(xhttp.responseText);
        } catch (err) {
            parsed = null;
        }

        if (xhttp.status === 401 || xhttp.status === 403) {
            window.location.href = 'login.php';
            return;
        }

        if (xhttp.status < 200 || xhttp.status >= 300 || !parsed || !parsed.success) {
            const msg = (parsed && parsed.message) ? parsed.message : 'Failed to load users list.';
            showUserListAlert(msg, 'error');
            return;
        }

        const users = Array.isArray(parsed.users)
            ? parsed.users
            : (Array.isArray(parsed.data) ? parsed.data : []);
        renderUsersRows(users);
    };

    xhttp.onerror = function () {
        setUserListLoading(false);
        showUserListAlert('Network error while loading users.', 'error');
    };

    xhttp.send();
}

function initAdminTabs() {
    const navButtons = document.querySelectorAll('.admin-nav-btn[data-view]');
    const viewSections = document.querySelectorAll('.admin-view[data-view-section]');

    if (!navButtons.length || !viewSections.length) return;

    function activateView(viewName) {
        viewSections.forEach(function (section) {
            const isTarget = section.getAttribute('data-view-section') === viewName;
            section.hidden = !isTarget;
            section.classList.toggle('is-active', isTarget);
        });

        navButtons.forEach(function (btn) {
            const isTarget = btn.getAttribute('data-view') === viewName;
            btn.classList.toggle('is-active', isTarget);
            btn.setAttribute('aria-pressed', isTarget ? 'true' : 'false');
        });

        if (viewName === 'users') {
            loadUsersList();
        }
    }

    navButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetView = btn.getAttribute('data-view');
            if (targetView) {
                activateView(targetView);
            }
        });
    });
}
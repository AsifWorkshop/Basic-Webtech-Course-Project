document.addEventListener('DOMContentLoaded', function () {
    initAdminProfile();
});

function initAdminProfile() {
    const profileTabBtn = document.getElementById('nav-profile');
    const refreshBtn = document.getElementById('profile-refresh-btn');
    const profileForm = document.getElementById('admin-profile-form');
    const avatarInput = document.getElementById('admin-profile-avatar');

    if (profileTabBtn) {
        profileTabBtn.addEventListener('click', function () {
            loadAdminProfile();
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            loadAdminProfile();
        });
    }

    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            const file = avatarInput.files && avatarInput.files[0];
            const preview = document.getElementById('admin-profile-avatar-preview');
            if (file && preview) {
                preview.src = URL.createObjectURL(file);
            }
        });
    }

    if (profileForm) {
        profileForm.addEventListener('submit', function (event) {
            event.preventDefault();
            saveAdminProfile(profileForm);
        });
    }

    const profileSection = document.getElementById('profile-section');
    if (profileSection && !profileSection.hidden) {
        loadAdminProfile();
    }
}

function showProfileAlert(message, type) {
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

function setProfileLoading(isLoading) {
    const loadingEl = document.getElementById('admin-loading');
    const saveBtn = document.getElementById('admin-profile-save-btn');
    const refreshBtn = document.getElementById('profile-refresh-btn');

    if (loadingEl) {
        loadingEl.hidden = !isLoading;
    }
    if (saveBtn) {
        saveBtn.disabled = Boolean(isLoading);
    }
    if (refreshBtn) {
        refreshBtn.disabled = Boolean(isLoading);
    }
}
function resolveAdminAvatarUrl(profilePath) {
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

function populateAdminProfile(profile) {
    if (!profile) return;

    const usernameInput = document.getElementById('admin-profile-username');
    const emailInput = document.getElementById('admin-profile-email');
    const phoneInput = document.getElementById('admin-profile-phone');
    const currentPwdInput = document.getElementById('admin-profile-current-password');
    const newPwdInput = document.getElementById('admin-profile-new-password');
    const avatarInput = document.getElementById('admin-profile-avatar');

    const displayNameEl = document.getElementById('admin-profile-display-name');
    const roleBadgeEl = document.getElementById('admin-profile-role-badge');
    const createdAtEl = document.getElementById('admin-profile-created-at');
    const avatarPreviewEl = document.getElementById('admin-profile-avatar-preview');
    const headerIdentityEl = document.getElementById('admin-identity');

    if (usernameInput) usernameInput.value = profile.username || '';
    if (emailInput) emailInput.value = profile.email || '';
    if (phoneInput) phoneInput.value = profile.phone || '';
    if (currentPwdInput) currentPwdInput.value = '';
    if (newPwdInput) newPwdInput.value = '';
    if (avatarInput) avatarInput.value = '';

    if (displayNameEl) displayNameEl.textContent = profile.username || 'Admin';
    if (roleBadgeEl) roleBadgeEl.textContent = 'Role: ' + (profile.role ? String(profile.role).toUpperCase() : 'ADMIN');
    if (createdAtEl) createdAtEl.textContent = 'Member since: ' + (profile.created_at || '—');
    if (avatarPreviewEl) avatarPreviewEl.src = resolveAdminAvatarUrl(profile.profile);

    if (headerIdentityEl && profile.username) {
        headerIdentityEl.textContent = profile.username;
        headerIdentityEl.setAttribute('data-session-username', profile.username);
    }
}

function loadAdminProfile() {
    setProfileLoading(true);
    showProfileAlert('', '');

    const xhttp = new XMLHttpRequest();
    xhttp.open('GET', '../index.php/api/admin/profile', true);

    xhttp.onload = function () {
        setProfileLoading(false);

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
            const msg = (parsed && parsed.message) ? parsed.message : 'Failed to load profile.';
            showProfileAlert(msg, 'error');
            return;
        }

        const profileData = parsed.profile || parsed.data || parsed;
        populateAdminProfile(profileData);
    };

    xhttp.onerror = function () {
        setProfileLoading(false);
        showProfileAlert('Network error while loading profile.', 'error');
    };

    xhttp.send();
}

function saveAdminProfile(form) {
    setProfileLoading(true);
    showProfileAlert('', '');

    const formData = new FormData(form);

    const xhttp = new XMLHttpRequest();
    xhttp.open('POST', '../index.php/api/admin/profile', true);

    xhttp.onload = function () {
        setProfileLoading(false);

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
            const msg = (parsed && parsed.message) ? parsed.message : 'Failed to update profile.';
            showProfileAlert(msg, 'error');
            return;
        }

        const profileData = parsed.profile || parsed.data || parsed;
        populateAdminProfile(profileData);
        showProfileAlert(parsed.message || 'Profile updated successfully.', 'success');
    };

    xhttp.onerror = function () {
        setProfileLoading(false);
        showProfileAlert('Network error while saving profile.', 'error');
    };

    xhttp.send(formData);
}
document.addEventListener('DOMContentLoaded', function () {
    initPassengerProfile();
});

let passengerObjectUrl = null;

function initPassengerProfile() {
    const profileTabBtn = document.getElementById('nav-profile');
    const refreshBtn = document.getElementById('profile-refresh-btn');
    const profileForm = document.getElementById('passenger-profile-form');
    const avatarInput = document.getElementById('passenger-profile-avatar');

    if (profileTabBtn) {
        profileTabBtn.addEventListener('click', function () {
            loadPassengerProfile();
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            loadPassengerProfile();
        });
    }

    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            const file = avatarInput.files && avatarInput.files[0];
            const preview = document.getElementById('passenger-avatar-preview');
            if (!file || !preview) return;

            if (passengerObjectUrl) {
                URL.revokeObjectURL(passengerObjectUrl);
                passengerObjectUrl = null;
            }

            passengerObjectUrl = URL.createObjectURL(file);
            preview.onerror = null;
            preview.src = passengerObjectUrl;
            preview.hidden = false;
            preview.style.display = '';
        });
    }

    if (profileForm) {
        profileForm.addEventListener('submit', function (event) {
            event.preventDefault();
            savePassengerProfile(profileForm);
        });
    }

    const profileSection = document.getElementById('profile-section');
    if (profileSection && !profileSection.hidden) {
        loadPassengerProfile();
    }
}

function showPassengerProfileAlert(message, type) {
    const alertType = type || 'error';
    const alertEl = document.getElementById('passenger-alert');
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

function setPassengerProfileLoading(isLoading) {
    const loadingEl = document.getElementById('passenger-loading');
    const saveBtn = document.getElementById('passenger-profile-save-btn');
    const refreshBtn = document.getElementById('profile-refresh-btn');

    if (loadingEl) loadingEl.hidden = !isLoading;
    if (saveBtn) saveBtn.disabled = Boolean(isLoading);
    if (refreshBtn) refreshBtn.disabled = Boolean(isLoading);
}

function resolvePassengerAvatarUrl(profilePath) {
    const raw = String(profilePath || '').trim().replace(/\\/g, '/');
    if (!raw) {
        return '';
    }

    if (/^(https?:\/\/|\/|\.\.\/)/i.test(raw)) {
        return raw;
    }

    const cleaned = raw.replace(/^(\.\/|uploads\/)/i, '');
    return '../uploads/' + cleaned;
}

function populatePassengerProfile(profile) {
    if (!profile) return;

    const usernameInput = document.getElementById('passenger-profile-username');
    const emailInput = document.getElementById('passenger-profile-email');
    const phoneInput = document.getElementById('passenger-profile-phone');
    const currentPwdInput = document.getElementById('passenger-profile-current-password');
    const newPwdInput = document.getElementById('passenger-profile-new-password');
    const avatarInput = document.getElementById('passenger-profile-avatar');

    const displayNameEl = document.getElementById('passenger-profile-display-name');
    const roleBadgeEl = document.getElementById('passenger-profile-role-badge');
    const avatarPreviewEl = document.getElementById('passenger-avatar-preview');
    const headerIdentityEl = document.getElementById('passenger-identity');

    if (usernameInput) usernameInput.value = profile.username || '';
    if (emailInput) emailInput.value = profile.email || '';
    if (phoneInput) phoneInput.value = profile.phone || '';
    if (currentPwdInput) currentPwdInput.value = '';
    if (newPwdInput) newPwdInput.value = '';
    if (avatarInput) avatarInput.value = '';

    if (displayNameEl) displayNameEl.textContent = profile.username || 'Passenger';
    if (roleBadgeEl) {
        roleBadgeEl.textContent = 'Role: ' + (profile.role ? String(profile.role).toUpperCase() : 'PASSENGER');
    }

    if (avatarPreviewEl) {
        if (passengerObjectUrl) {
            URL.revokeObjectURL(passengerObjectUrl);
            passengerObjectUrl = null;
        }

        const resolved = resolvePassengerAvatarUrl(profile.profile);
        if (resolved) {
            const sep = resolved.indexOf('?') === -1 ? '?' : '&';
            avatarPreviewEl.onerror = function () {
                avatarPreviewEl.onerror = null;
                avatarPreviewEl.removeAttribute('src');
                avatarPreviewEl.hidden = true;
                avatarPreviewEl.style.display = 'none';
            };
            avatarPreviewEl.src = resolved + sep + 't=' + Date.now();
            avatarPreviewEl.hidden = false;
            avatarPreviewEl.style.display = '';
        } else {
            avatarPreviewEl.onerror = null;
            avatarPreviewEl.removeAttribute('src');
            avatarPreviewEl.hidden = true;
            avatarPreviewEl.style.display = 'none';
        }
    }

    if (headerIdentityEl && profile.username) {
        headerIdentityEl.textContent = profile.username;
        headerIdentityEl.setAttribute('data-session-username', profile.username);
    }
}

function requestPassengerProfile(method, formData, errorMessage) {
    setPassengerProfileLoading(true);
    showPassengerProfileAlert('', '');

    const xhttp = new XMLHttpRequest();
    xhttp.open(method, '../index.php/api/passenger/profile', true);

    xhttp.onload = function () {
        setPassengerProfileLoading(false);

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
            const msg = (parsed && parsed.message) ? parsed.message : errorMessage;
            showPassengerProfileAlert(msg, 'error');
            return;
        }

        const profileData = parsed.profile || parsed.data || parsed;
        populatePassengerProfile(profileData);

        if (method === 'POST') {
            showPassengerProfileAlert(parsed.message || 'Profile updated successfully.', 'success');
        }
    };

    xhttp.onerror = function () {
        setPassengerProfileLoading(false);
        showPassengerProfileAlert('Network error while communicating with server.', 'error');
    };

    xhttp.send(formData || null);
}

function loadPassengerProfile() {
    requestPassengerProfile('GET', null, 'Failed to load profile.');
}

function savePassengerProfile(form) {
    requestPassengerProfile('POST', new FormData(form), 'Failed to update profile.');
}
document.addEventListener('DOMContentLoaded', function () {
    initAdminOverview();

    const refreshBtn = document.getElementById('overview-refresh-btn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchAdminOverview();
        });
    }
});

function setOverviewAlert(message, type = 'error') {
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
    alertEl.setAttribute('data-alert-type', type);
}

function setOverviewLoading(isLoading) {
    const loadingEl = document.getElementById('admin-loading');
    const refreshBtn = document.getElementById('overview-refresh-btn');

    if (loadingEl) {
        loadingEl.hidden = !isLoading;
    }
    if (refreshBtn) {
        refreshBtn.disabled = Boolean(isLoading);
    }
}

function renderOverviewStats(stats) {
    const safeStats = stats || {};

    const cardMap = {
        'stat-total-users': safeStats.total_users,
        'stat-active-accounts': safeStats.active_accounts,
        'stat-drivers': safeStats.drivers,
        'stat-dispatchers': safeStats.dispatchers,
        'stat-passengers': safeStats.passengers,
        'stat-total-rides': safeStats.total_rides
    };

    Object.keys(cardMap).forEach(function (elementId) {
        const el = document.getElementById(elementId);
        if (!el) return;

        const val = cardMap[elementId];
        el.textContent = (val !== undefined && val !== null && val !== '')
            ? String(val)
            : '0';
    });
}

function redirectToLogin() {
    window.location.href = 'login.php';
}

function verifyAdminSessionThenLoadOverview() {
    const bodyEl = document.getElementById('admin-body');
    const verifyUrl = (bodyEl && bodyEl.getAttribute('data-verify-url'))
        ? bodyEl.getAttribute('data-verify-url')
        : '../index.php/api/auth/verify?role=admin';

    const verifyXhttp = new XMLHttpRequest();
    verifyXhttp.open('GET', verifyUrl, true);

    verifyXhttp.onload = function () {
        let verified = null;
        try {
            verified = JSON.parse(verifyXhttp.responseText);
        } catch (err) {
            verified = null;
        }

        if (verifyXhttp.status < 200 || verifyXhttp.status >= 300 || !verified || !verified.success) {
            setOverviewLoading(false);
            redirectToLogin();
            return;
        }

        const role = String(
            (verified.user && verified.user.role) || verified.role || ''
        ).toLowerCase();

        if (role !== 'admin') {
            setOverviewLoading(false);
            redirectToLogin();
            return;
        }

        const identityEl = document.getElementById('admin-identity');
        const displayName = verified.username || (verified.user && verified.user.username);
        if (identityEl && displayName) {
            identityEl.textContent = displayName;
            identityEl.setAttribute('data-session-username', displayName);
        }

        requestOverviewEndpoint();
    };

    verifyXhttp.onerror = function () {
        setOverviewLoading(false);
        setOverviewAlert('Network error while verifying admin session.', 'error');
    };

    verifyXhttp.send();
}

function requestOverviewEndpoint() {
    const xhttp = new XMLHttpRequest();
    xhttp.open('GET', '../index.php/api/admin/overview', true);

    xhttp.onload = function () {
        setOverviewLoading(false);

        let parsed = null;
        try {
            parsed = JSON.parse(xhttp.responseText);
        } catch (err) {
            parsed = null;
        }

        if (xhttp.status === 401 || xhttp.status === 403) {
            redirectToLogin();
            return;
        }

        if (xhttp.status < 200 || xhttp.status >= 300 || !parsed || !parsed.success) {
            const errMsg = (parsed && parsed.message)
                ? parsed.message
                : 'Failed to load admin overview statistics.';
            setOverviewAlert(errMsg, 'error');
            return;
        }

        setOverviewAlert('', '');
        const overviewData = parsed.overview || parsed.data || {};
        renderOverviewStats(overviewData);
    };

    xhttp.onerror = function () {
        setOverviewLoading(false);
        setOverviewAlert('Network error while fetching overview metrics.', 'error');
    };

    xhttp.send();
}

function fetchAdminOverview() {
    setOverviewLoading(true);
    setOverviewAlert('', '');
    verifyAdminSessionThenLoadOverview();
}

function initAdminOverview() {
    fetchAdminOverview();
}


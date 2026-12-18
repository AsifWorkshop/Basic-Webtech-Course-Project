document.addEventListener('DOMContentLoaded', function () {
    initPassengerDashboard();
});

function initPassengerDashboard() {
    const navButtons = document.querySelectorAll('#passenger-nav .admin-nav-btn[data-view]');
    const sections = document.querySelectorAll('#passenger-main .admin-view[data-view-section]');
    const logoutBtn = document.getElementById('logout-btn');
    const bodyEl = document.body;

    function switchPassengerView(viewName) {
        navButtons.forEach(function (btn) {
            const isMatch = btn.getAttribute('data-view') === viewName;
            btn.classList.toggle('is-active', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });

        sections.forEach(function (sec) {
            const isMatch = sec.getAttribute('data-view-section') === viewName;
            sec.classList.toggle('is-active', isMatch);
            sec.hidden = !isMatch;
        });
    }

    navButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const viewName = btn.getAttribute('data-view');
            if (viewName) {
                switchPassengerView(viewName);
            }
        });
    });

    if (logoutBtn && !logoutBtn.dataset.boundFallback) {
        logoutBtn.dataset.boundFallback = '1';
        logoutBtn.addEventListener('click', function () {
            const logoutUrl = (bodyEl && bodyEl.getAttribute('data-logout-url')) || '../index.php/api/logout';
            fetch(logoutUrl, {
                method: 'POST',
                credentials: 'same-origin'
            }).finally(function () {
                window.location.href = 'login.php';
            });
        });
    }
}
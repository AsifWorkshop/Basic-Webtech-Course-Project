document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('login-form');
    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            login();
        });
    }
});

function setFormMessage(message, isError = true) {
    const msgEl = document.getElementById('form-message');
    if (!msgEl) return;
    msgEl.textContent = message;
    msgEl.style.color = isError ? '#b91c1c' : '#15803d';
}

function validateLogin() {
    const loginEl = document.getElementById('login');
    const passwordEl = document.getElementById('password');

    const login = loginEl ? loginEl.value.trim() : '';
    const password = passwordEl ? passwordEl.value : '';

    if (!login) {
        setFormMessage('Please enter your email or username.');
        return null;
    }

    const isEmail = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/.test(login);
    const isUsername = /^(?=.{3,20}$)[A-Za-z0-9]+([._-][A-Za-z0-9]+)*$/.test(login);

    if (!isEmail && !isUsername) {
        setFormMessage('Enter a valid email address or 3-20 character username.');
        return null;
    }

    if (!password || password.length > 128) {
        setFormMessage('Please enter your password.');
        return null;
    }

    return {
        login: isEmail ? login.toLowerCase() : login,
        password: password
    };
}

function verifySessionAndRedirect(fallbackRole) {
    const verifyXhttp = new XMLHttpRequest();
    const roleQuery = fallbackRole ? ('?role=' + encodeURIComponent(fallbackRole)) : '';
    verifyXhttp.open('GET', '../index.php/api/auth/verify' + roleQuery, true);

    verifyXhttp.onload = function () {
        let verified = null;
        try {
            verified = JSON.parse(verifyXhttp.responseText);
        } catch (err) {
            verified = null;
        }

        if (verifyXhttp.status < 200 || verifyXhttp.status >= 300 || !verified || !verified.success) {
            setFormMessage('Session could not be verified. Please log in again.', true);
            return;
        }

        const confirmedRole = (
            (verified.user && verified.user.role) ||
            verified.role ||
            fallbackRole ||
            ''
        ).toLowerCase();

        const dashboardMap = {
            passenger: 'passengerDashboard.php',
            driver: 'driverDashboard.php',
            dispatcher: 'dispatcherDashboard.php',
            admin: 'adminDashboard.php'
        };

        const targetPage = dashboardMap[confirmedRole];
        if (!targetPage) {
            setFormMessage('Unauthorized or unrecognized account role.', true);
            return;
        }

        setFormMessage('Session verified! Redirecting...', false);
        setTimeout(function () {
            window.location.href = targetPage;
        }, 500);
    };

    verifyXhttp.onerror = function () {
        setFormMessage('Network error while verifying session.', true);
    };

    verifyXhttp.send();
}

function login() {
    const payload = validateLogin();
    if (!payload) {
        return;
    }

    const submitBtn = document.getElementById('login-submit-btn');
    if (submitBtn) {
        submitBtn.disabled = true;
    }

    setFormMessage('', false);

    const xhttp = new XMLHttpRequest();
    xhttp.open('POST', '../index.php/api/login', true);
    xhttp.setRequestHeader('Content-Type', 'application/json');

    xhttp.onload = function () {
        if (submitBtn) {
            submitBtn.disabled = false;
        }

        let parsed = null;
        try {
            parsed = JSON.parse(xhttp.responseText);
        } catch (err) {
            parsed = null;
        }

        if (xhttp.status >= 200 && xhttp.status < 300 && parsed && parsed.success) {
            const initialRole = (parsed.user && parsed.user.role)
                ? parsed.user.role
                : parsed.role;

            setFormMessage('Login successful! Verifying session...', false);
            verifySessionAndRedirect(initialRole);
        } else {
            const errMsg = (parsed && parsed.message)
                ? parsed.message
                : 'Invalid credentials. Please try again.';
            setFormMessage(errMsg, true);
        }
    };

    xhttp.onerror = function () {
        if (submitBtn) {
            submitBtn.disabled = false;
        }
        setFormMessage('Network error. Could not reach the server.', true);
    };

    xhttp.send(JSON.stringify(payload));
}
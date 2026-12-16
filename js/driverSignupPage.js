document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('driver-signup-form');
    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            driverSignup();
        });
    }

    const uploadBtn = document.getElementById('upload-pic-btn');
    if (uploadBtn) {
        uploadBtn.addEventListener('click', uploadProfilePicture);
    }
});

function setFormMessage(message, isError = true) {
    const msgEl = document.getElementById('form-message');
    if (!msgEl) return;
    msgEl.textContent = message;
    msgEl.style.color = isError ? '#b91c1c' : '#15803d';
}

function setUploadStatus(message, isError = true) {
    const statusEl = document.getElementById('upload-status');
    if (!statusEl) return;
    statusEl.textContent = message;
    statusEl.style.color = isError ? '#b91c1c' : '#15803d';
}

function uploadProfilePicture() {
    const fileInput = document.getElementById('profile_pic');
    const pathInput = document.getElementById('profile_path');

    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        setUploadStatus('Please choose a profile picture first.', true);
        return;
    }

    const file = fileInput.files[0];
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxBytes = 2 * 1024 * 1024; // 2 MB

    if (!allowedTypes.includes(file.type)) {
        setUploadStatus('Only JPG, PNG, or WEBP images are allowed.', true);
        return;
    }

    if (file.size > maxBytes) {
        setUploadStatus('Profile picture must be 2 MB or smaller.', true);
        return;
    }

    setUploadStatus('Uploading picture...', false);

    const formData = new FormData();
    formData.append('profile_pic', file);

    const xhttp = new XMLHttpRequest();
    xhttp.open('POST', '../index.php/api/upload/profile', true);

    xhttp.onload = function () {
        let parsed = null;
        try {
            parsed = JSON.parse(xhttp.responseText);
        } catch (err) {
            parsed = null;
        }

        if (xhttp.status >= 200 && xhttp.status < 300 && parsed && parsed.success && parsed.path) {
            if (pathInput) {
                pathInput.value = parsed.path;
            }
            setUploadStatus('Uploaded: ' + parsed.path, false);
        } else {
            const errMsg = (parsed && parsed.message)
                ? parsed.message
                : 'Image upload failed.';
            setUploadStatus(errMsg, true);
        }
    };

    xhttp.onerror = function () {
        setUploadStatus('Network error while uploading image.', true);
    };

    xhttp.send(formData);
}

function driverSignup() {
    const payload = validateDriverForm();
    if (!payload) {
        return;
    }

    setFormMessage('', false);

    const xhttp = new XMLHttpRequest();
    xhttp.open('POST', '../index.php/api/signup', true);
    xhttp.setRequestHeader('Content-Type', 'application/json');

    xhttp.onload = function () {
        let parsed = null;
        try {
            parsed = JSON.parse(xhttp.responseText);
        } catch (err) {
            parsed = null;
        }

        if (xhttp.status === 201 && parsed && parsed.success) {
            console.log('Driver signup successful:', parsed);
            setFormMessage('Driver account created successfully! Redirecting to login...', false);
            setTimeout(function () {
                window.location.href = 'login.php?role=driver';
            }, 800);
        } else {
            console.log('Driver signup failed:', xhttp.status, xhttp.responseText);
            const errMsg = (parsed && parsed.message)
                ? parsed.message
                : 'Driver registration failed. Please check your details and try again.';
            setFormMessage(errMsg, true);
        }
    };

    xhttp.onerror = function () {
        console.log('Network error while sending driver signup request.');
        setFormMessage('Network error. Could not reach the server.', true);
    };

    xhttp.send(JSON.stringify(payload));
}

function validateDriverForm() {
    const usernameEl     = document.getElementById('username');
    const emailEl        = document.getElementById('email');
    const phoneEl        = document.getElementById('phone');
    const passwordEl     = document.getElementById('password');
    const profileEl      = document.getElementById('profile_path');
    const licenseEl      = document.getElementById('license_number');
    const vehicleTypeEl  = document.getElementById('vehicle_type');
    const vehicleModelEl = document.getElementById('vehicle_model');
    const vehiclePlateEl = document.getElementById('vehicle_plate');

    const username     = usernameEl ? usernameEl.value.trim() : '';
    const email        = emailEl ? emailEl.value.trim().toLowerCase() : '';
    const phone        = phoneEl ? phoneEl.value.trim() : '';
    const password     = passwordEl ? passwordEl.value : '';
    let profile        = profileEl ? profileEl.value.trim() : '';
    const licenseNum   = licenseEl ? licenseEl.value.trim().toUpperCase() : '';
    const vehicleType  = vehicleTypeEl ? vehicleTypeEl.value.trim() : '';
    const vehicleModel = vehicleModelEl ? vehicleModelEl.value.trim() : '';
    const vehiclePlate = vehiclePlateEl ? vehiclePlateEl.value.trim().toUpperCase() : '';

    if (!/^(?=.{3,20}$)[A-Za-z0-9]+([._-][A-Za-z0-9]+)*$/.test(username)) {
        setFormMessage('Username must be 3-20 characters using letters, numbers, dots, hyphens, or underscores.');
        return null;
    }

    if (!/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/.test(email)) {
        setFormMessage('Please enter a valid email address.');
        return null;
    }

    if (!/^\+?[0-9][0-9\s\-]{6,18}[0-9]$/.test(phone)) {
        setFormMessage('Please enter a valid phone number.');
        return null;
    }

    if (!/^(?=.*[A-Za-z])(?=.*\d).{8,128}$/.test(password)) {
        setFormMessage('Password must be at least 8 characters and include at least one letter and one number.');
        return null;
    }

    if (profile !== '') {
        profile = profile.replace(/\\/g, '/').replace(/^\/+/, '');
        if (profile.includes('..') || !/^uploads\/[A-Za-z0-9._\/-]+\.(jpg|jpeg|png|webp)$/i.test(profile)) {
            setFormMessage('Invalid profile picture path.');
            return null;
        }
    } else {
        profile = null;
    }

    if (!/^[A-Z0-9\s\-]{4,30}$/.test(licenseNum)) {
        setFormMessage('License number must be 4-30 characters (letters, numbers, spaces, or hyphens).');
        return null;
    }

    if (!/^[A-Za-z0-9\s\-]{2,30}$/.test(vehicleType)) {
        setFormMessage('Vehicle type must be 2-30 valid characters.');
        return null;
    }

    if (!/^[A-Za-z0-9\s.\-\/]{2,60}$/.test(vehicleModel)) {
        setFormMessage('Vehicle model must be 2-60 valid characters.');
        return null;
    }

    if (!/^[A-Z0-9\s\-]{3,20}$/.test(vehiclePlate)) {
        setFormMessage('Vehicle plate number must be 3-20 valid characters.');
        return null;
    }

    return {
        role: 'driver',
        username: username,
        email: email,
        phone: phone,
        password: password,
        profile: profile,
        license_number: licenseNum,
        vehicle_type: vehicleType,
        vehicle_model: vehicleModel,
        vehicle_plate: vehiclePlate
    };
}
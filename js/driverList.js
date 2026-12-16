document.addEventListener('DOMContentLoaded', function () {
    initDriverList();
});

function initDriverList() {
    const refreshBtn = document.getElementById('drivers-refresh-btn');
    const driversTabBtn = document.getElementById('nav-drivers');

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            loadDriversList();
        });
    }

    if (driversTabBtn) {
        driversTabBtn.addEventListener('click', function () {
            loadDriversList();
        });
    }

    const driversSection = document.getElementById('drivers-section');
    if (driversSection && !driversSection.hidden) {
        loadDriversList();
    }
}

function showDriverListAlert(message, type) {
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

function setDriverListLoading(isLoading) {
    const loadingEl = document.getElementById('admin-loading');
    const refreshBtn = document.getElementById('drivers-refresh-btn');

    if (loadingEl) {
        loadingEl.hidden = !isLoading;
    }
    if (refreshBtn) {
        refreshBtn.disabled = Boolean(isLoading);
    }
}

function getDriverStatusBadgeClass(statusValue) {
    const normalized = String(statusValue || '').toLowerCase().trim();

    if (normalized === 'active' || normalized === 'available' || normalized === 'online' || normalized === 'approved') {
        return 'status-badge is-active';
    }
    if (normalized === 'inactive' || normalized === 'offline' || normalized === 'suspended' || normalized === 'rejected') {
        return 'status-badge is-inactive';
    }
    if (normalized === 'busy' || normalized === 'on_trip' || normalized === 'in_progress' || normalized === 'pending') {
        return 'status-badge is-pending';
    }
    return 'status-badge';
}

function formatDriverStatusLabel(statusValue) {
    const raw = String(statusValue || 'unknown').trim();
    if (!raw) return 'Unknown';
    return raw
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, function (ch) {
            return ch.toUpperCase();
        });
}

function renderDriversRows(drivers) {
    const tbody = document.getElementById('drivers-table-body');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (!Array.isArray(drivers) || drivers.length === 0) {
        const emptyRow = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = 6;
        emptyCell.textContent = 'No drivers found.';
        emptyRow.appendChild(emptyCell);
        tbody.appendChild(emptyRow);
        return;
    }

    drivers.forEach(function (driver) {
        const driverId = String(driver.id || driver.driver_id || '');
        const driverLabel = driver.driver_name || driver.username || driver.name || ('Driver #' + driverId);
        const licenseNumber = driver.license_number || driver.license_no || driver.license || '—';
        const vehicleType = driver.vehicle_type || driver.type || '—';
        const vehicleModel = driver.vehicle_model || driver.model || '—';
        const plateNumber = driver.plate_number || driver.vehicle_plate || driver.plate || '—';
        const statusRaw = driver.status || driver.driver_status || driver.availability_status || 'inactive';

        const row = document.createElement('tr');
        row.setAttribute('data-driver-id', driverId);

        const driverCell = document.createElement('td');
        driverCell.setAttribute('data-cell', 'driver');
        driverCell.textContent = String(driverLabel);

        const licenseCell = document.createElement('td');
        licenseCell.setAttribute('data-cell', 'license');
        licenseCell.textContent = String(licenseNumber);

        const vehicleTypeCell = document.createElement('td');
        vehicleTypeCell.setAttribute('data-cell', 'vehicle-type');
        vehicleTypeCell.textContent = String(vehicleType);

        const vehicleModelCell = document.createElement('td');
        vehicleModelCell.setAttribute('data-cell', 'vehicle-model');
        vehicleModelCell.textContent = String(vehicleModel);

        const plateCell = document.createElement('td');
        plateCell.setAttribute('data-cell', 'plate');
        plateCell.textContent = String(plateNumber);

        const statusCell = document.createElement('td');
        statusCell.setAttribute('data-cell', 'status');
        const badge = document.createElement('span');
        badge.className = getDriverStatusBadgeClass(statusRaw);
        badge.textContent = formatDriverStatusLabel(statusRaw);
        statusCell.appendChild(badge);

        row.appendChild(driverCell);
        row.appendChild(licenseCell);
        row.appendChild(vehicleTypeCell);
        row.appendChild(vehicleModelCell);
        row.appendChild(plateCell);
        row.appendChild(statusCell);

        tbody.appendChild(row);
    });
}

function loadDriversList() {
    setDriverListLoading(true);
    showDriverListAlert('', '');

    const xhttp = new XMLHttpRequest();
    xhttp.open('GET', '../index.php/api/admin/drivers', true);

    xhttp.onload = function () {
        setDriverListLoading(false);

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
            const msg = (parsed && parsed.message) ? parsed.message : 'Failed to load drivers list.';
            showDriverListAlert(msg, 'error');
            return;
        }

        const drivers = Array.isArray(parsed.drivers)
            ? parsed.drivers
            : (Array.isArray(parsed.data) ? parsed.data : []);
        renderDriversRows(drivers);
    };

    xhttp.onerror = function () {
        setDriverListLoading(false);
        showDriverListAlert('Network error while loading drivers.', 'error');
    };

    xhttp.send();
}
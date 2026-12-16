document.addEventListener('DOMContentLoaded', function () {
    initRideList();
});

function initRideList() {
    const statusFilter = document.getElementById('ride-status-filter');
    const refreshBtn = document.getElementById('rides-refresh-btn');
    const ridesTabBtn = document.getElementById('nav-rides');

    if (statusFilter) {
        statusFilter.addEventListener('change', function () {
            loadRidesList();
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            loadRidesList();
        });
    }

    if (ridesTabBtn) {
        ridesTabBtn.addEventListener('click', function () {
            loadRidesList();
        });
    }

    const ridesSection = document.getElementById('rides-section');
    if (ridesSection && !ridesSection.hidden) {
        loadRidesList();
    }
}

function showRideListAlert(message, type) {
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

function setRideListLoading(isLoading) {
    const loadingEl = document.getElementById('admin-loading');
    const refreshBtn = document.getElementById('rides-refresh-btn');
    const statusFilter = document.getElementById('ride-status-filter');

    if (loadingEl) {
        loadingEl.hidden = !isLoading;
    }
    if (refreshBtn) {
        refreshBtn.disabled = Boolean(isLoading);
    }
    if (statusFilter) {
        statusFilter.disabled = Boolean(isLoading);
    }
}

function getRideStatusBadgeClass(statusValue) {
    const normalized = String(statusValue || '').toLowerCase().trim();

    if (normalized === 'completed') {
        return 'status-badge is-completed';
    }
    if (normalized === 'cancelled') {
        return 'status-badge is-cancelled';
    }
    if (
        normalized === 'in_progress' ||
        normalized === 'awaiting_passenger_selection' ||
        normalized === 'requested'
    ) {
        return 'status-badge is-pending';
    }
    if (normalized === 'dispatching' || normalized === 'confirmed') {
        return 'status-badge is-dispatched';
    }
    return 'status-badge';
}

function formatRideStatusLabel(statusValue) {
    const raw = String(statusValue || 'unknown').trim();
    if (!raw) return 'Unknown';
    return raw
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, function (ch) {
            return ch.toUpperCase();
        });
}

function renderRidesRows(rides) {
    const tbody = document.getElementById('rides-table-body');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (!Array.isArray(rides) || rides.length === 0) {
        const emptyRow = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = 6;
        emptyCell.textContent = 'No rides found for the selected status.';
        emptyRow.appendChild(emptyCell);
        tbody.appendChild(emptyRow);
        return;
    }

    rides.forEach(function (ride) {
        const rideId = String(ride.trip_id || ride.id || '');
        const passengerLabel = ride.passenger_name || (ride.passenger_id ? ('Passenger #' + ride.passenger_id) : '—');
        const driverLabel = ride.driver_name || (ride.selected_driver_id ? ('Driver #' + ride.selected_driver_id) : 'Unassigned');
        const pickupLabel = ride.pickup_location || '—';
        const dropoffLabel = ride.dropoff_location || '—';
        const statusRaw = ride.new_status || ride.status || 'requested';

        const row = document.createElement('tr');
        row.setAttribute('data-ride-id', rideId);

        const idCell = document.createElement('td');
        idCell.setAttribute('data-cell', 'id');
        idCell.textContent = rideId;

        const passengerCell = document.createElement('td');
        passengerCell.setAttribute('data-cell', 'passenger');
        passengerCell.textContent = String(passengerLabel);

        const driverCell = document.createElement('td');
        driverCell.setAttribute('data-cell', 'driver');
        driverCell.textContent = String(driverLabel);

        const pickupCell = document.createElement('td');
        pickupCell.setAttribute('data-cell', 'pickup');
        pickupCell.textContent = String(pickupLabel);

        const dropoffCell = document.createElement('td');
        dropoffCell.setAttribute('data-cell', 'dropoff');
        dropoffCell.textContent = String(dropoffLabel);

        const statusCell = document.createElement('td');
        statusCell.setAttribute('data-cell', 'status');
        const badge = document.createElement('span');
        badge.className = getRideStatusBadgeClass(statusRaw);
        badge.textContent = formatRideStatusLabel(statusRaw);
        statusCell.appendChild(badge);

        row.appendChild(idCell);
        row.appendChild(passengerCell);
        row.appendChild(driverCell);
        row.appendChild(pickupCell);
        row.appendChild(dropoffCell);
        row.appendChild(statusCell);

        tbody.appendChild(row);
    });
}

function loadRidesList() {
    const statusFilter = document.getElementById('ride-status-filter');
    const selectedStatus = statusFilter ? String(statusFilter.value || 'all').trim() : 'all';

    let url = '../index.php/api/admin/rides';
    if (selectedStatus && selectedStatus !== 'all') {
        url += '?status=' + encodeURIComponent(selectedStatus);
    }

    setRideListLoading(true);
    showRideListAlert('', '');

    const xhttp = new XMLHttpRequest();
    xhttp.open('GET', url, true);

    xhttp.onload = function () {
        setRideListLoading(false);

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
            const msg = (parsed && parsed.message) ? parsed.message : 'Failed to load rides and dispatches.';
            showRideListAlert(msg, 'error');
            return;
        }

        const rides = Array.isArray(parsed.rides)
            ? parsed.rides
            : (Array.isArray(parsed.trips) ? parsed.trips : (Array.isArray(parsed.data) ? parsed.data : []));
        renderRidesRows(rides);
    };

    xhttp.onerror = function () {
        setRideListLoading(false);
        showRideListAlert('Network error while loading rides.', 'error');
    };

    xhttp.send();
}
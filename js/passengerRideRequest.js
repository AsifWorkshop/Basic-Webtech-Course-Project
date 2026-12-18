document.addEventListener('DOMContentLoaded', function () {
    initPassengerRideRequest();
});

function initPassengerRideRequest() {
    const form = document.getElementById('request-ride-form');
    const activeRefreshBtn = document.getElementById('active-refresh-btn');
    const activeNavBtn = document.getElementById('nav-active');
    const cancelBtn = document.getElementById('active-trip-cancel-btn');

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            submitRideRequest(form);
        });
    }

    if (activeRefreshBtn) {
        activeRefreshBtn.addEventListener('click', function () {
            loadActivePassengerRide();
        });
    }

    if (activeNavBtn) {
        activeNavBtn.addEventListener('click', function () {
            loadActivePassengerRide();
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            cancelActivePassengerRide();
        });
    }

    const activeSection = document.getElementById('active-section');
    if (activeSection && !activeSection.hidden) {
        loadActivePassengerRide();
    }
}

function showPassengerRideAlert(message, type) {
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
    alertEl.setAttribute('data-alert-type', type || 'error');
}

function setPassengerRideLoading(isLoading) {
    const loadingEl = document.getElementById('passenger-loading');
    const submitBtn = document.getElementById('request-ride-btn');
    const refreshBtn = document.getElementById('active-refresh-btn');
    const cancelBtn = document.getElementById('active-trip-cancel-btn');

    if (loadingEl) loadingEl.hidden = !isLoading;
    if (submitBtn) submitBtn.disabled = Boolean(isLoading);
    if (refreshBtn) refreshBtn.disabled = Boolean(isLoading);
    if (cancelBtn && !cancelBtn.dataset.locked) {
        cancelBtn.disabled = Boolean(isLoading);
    }
}

function switchPassengerRideView(viewName) {
    const navButtons = document.querySelectorAll('#passenger-nav .admin-nav-btn[data-view]');
    const sections = document.querySelectorAll('#passenger-main .admin-view[data-view-section]');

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

function renderActivePassengerTrip(trip) {
    const emptyEl = document.getElementById('active-trip-empty');
    const detailsEl = document.getElementById('active-trip-details');
    const offersWrapper = document.getElementById('driver-offers-wrapper');

    if (!trip || !trip.id) {
        if (emptyEl) emptyEl.hidden = false;
        if (detailsEl) detailsEl.hidden = true;
        if (offersWrapper) offersWrapper.hidden = true;
        return;
    }

    if (emptyEl) emptyEl.hidden = true;
    if (detailsEl) detailsEl.hidden = false;

    const idEl = document.getElementById('active-trip-id');
    const statusEl = document.getElementById('active-trip-status');
    const pickupEl = document.getElementById('active-trip-pickup');
    const dropoffEl = document.getElementById('active-trip-dropoff');
    const fareEl = document.getElementById('active-trip-fare');
    const finalFareEl = document.getElementById('active-trip-final-fare');
    const cancelBtn = document.getElementById('active-trip-cancel-btn');

    const status = String(trip.status || 'requested').toLowerCase();

    if (idEl) idEl.textContent = trip.id;
    if (statusEl) statusEl.textContent = status.replace(/_/g, ' ').toUpperCase();
    if (pickupEl) pickupEl.textContent = trip.pickup_location || '—';
    if (dropoffEl) dropoffEl.textContent = trip.dropoff_location || '—';
    if (fareEl) fareEl.textContent = Number(trip.passenger_fare || 0).toFixed(2);
    if (finalFareEl) {
        finalFareEl.textContent = trip.final_fare !== null && trip.final_fare !== undefined && trip.final_fare !== ''
            ? Number(trip.final_fare).toFixed(2) + ' BDT'
            : 'Pending';
    }

    if (cancelBtn) {
        cancelBtn.dataset.tripId = String(trip.id);
        const canCancel = ['requested', 'dispatching', 'awaiting_passenger', 'accepted'].includes(status);
        cancelBtn.disabled = !canCancel;
        cancelBtn.dataset.locked = canCancel ? '' : '1';
    }
}

async function submitRideRequest(form) {
    const pickupEl = document.getElementById('pickup-location');
    const dropoffEl = document.getElementById('dropoff-location');
    const fareEl = document.getElementById('passenger-fare');

    const pickup = pickupEl ? pickupEl.value.trim() : '';
    const dropoff = dropoffEl ? dropoffEl.value.trim() : '';
    const fare = fareEl ? Number(fareEl.value.trim()) : NaN;

    if (!pickup || !dropoff || !Number.isFinite(fare) || fare <= 0) {
        showPassengerRideAlert('Please enter pickup location, dropoff location, and a valid fare.', 'error');
        return;
    }

    setPassengerRideLoading(true);
    showPassengerRideAlert('', '');

    try {
        const res = await fetch('../index.php/api/passenger/rides', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pickup_location: pickup,
                dropoff_location: dropoff,
                passenger_fare: fare
            })
        });

        if (res.status === 401 || res.status === 403) {
            window.location.href = 'login.php';
            return;
        }

        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.success) {
            showPassengerRideAlert((data && data.message) || 'Failed to submit ride request.', 'error');
            return;
        }

        form.reset();
        renderActivePassengerTrip(data.trip || data.data || null);
        switchPassengerRideView('active');
        showPassengerRideAlert(data.message || 'Ride request submitted.', 'success');
    } catch (err) {
        showPassengerRideAlert('Network error while submitting ride request.', 'error');
    } finally {
        setPassengerRideLoading(false);
    }
}

async function loadActivePassengerRide() {
    setPassengerRideLoading(true);

    try {
        const res = await fetch('../index.php/api/passenger/rides/active', {
            method: 'GET',
            credentials: 'same-origin'
        });

        if (res.status === 401 || res.status === 403) {
            window.location.href = 'login.php';
            return;
        }

        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.success) {
            showPassengerRideAlert((data && data.message) || 'Failed to load active ride.', 'error');
            return;
        }

        renderActivePassengerTrip(data.trip || data.data || null);
    } catch (err) {
        showPassengerRideAlert('Network error while loading active ride.', 'error');
    } finally {
        setPassengerRideLoading(false);
    }
}

async function cancelActivePassengerRide() {
    const cancelBtn = document.getElementById('active-trip-cancel-btn');
    const tripId = cancelBtn ? Number(cancelBtn.dataset.tripId || 0) : 0;
    if (!tripId) return;

    setPassengerRideLoading(true);
    showPassengerRideAlert('', '');

    try {
        const res = await fetch('../index.php/api/passenger/rides/cancel', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ trip_id: tripId })
        });

        if (res.status === 401 || res.status === 403) {
            window.location.href = 'login.php';
            return;
        }

        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.success) {
            showPassengerRideAlert((data && data.message) || 'Failed to cancel ride.', 'error');
            return;
        }

        renderActivePassengerTrip(null);
        showPassengerRideAlert(data.message || 'Ride cancelled.', 'success');
    } catch (err) {
        showPassengerRideAlert('Network error while cancelling ride.', 'error');
    } finally {
        setPassengerRideLoading(false);
    }
}



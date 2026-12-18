document.addEventListener('DOMContentLoaded', function () {
    initPassengerRideOffers();
});

function initPassengerRideOffers() {
    const activeRefreshBtn = document.getElementById('active-refresh-btn');
    const activeNavBtn = document.getElementById('nav-active');
    const tripIdEl = document.getElementById('active-trip-id');

    if (activeRefreshBtn) {
        activeRefreshBtn.addEventListener('click', function () {
            const tripId = getCurrentActiveTripId();
            if (tripId) {
                loadRideOffers(tripId);
            }
        });
    }

    if (activeNavBtn) {
        activeNavBtn.addEventListener('click', function () {
            const tripId = getCurrentActiveTripId();
            if (tripId) {
                loadRideOffers(tripId);
            }
        });
    }

    if (tripIdEl) {
        let lastObservedTripId = getCurrentActiveTripId();

        const observer = new MutationObserver(function () {
            const currentTripId = getCurrentActiveTripId();
            if (currentTripId && currentTripId !== lastObservedTripId) {
                lastObservedTripId = currentTripId;
                loadRideOffers(currentTripId);
            } else if (!currentTripId && lastObservedTripId) {
                lastObservedTripId = 0;
                renderDriverOffers([], 0);
            }
        });

        observer.observe(tripIdEl, {
            childList: true,
            characterData: true,
            subtree: true
        });

        if (lastObservedTripId) {
            loadRideOffers(lastObservedTripId);
        }
    }
}

function getCurrentActiveTripId() {
    const tripIdEl = document.getElementById('active-trip-id');
    const cancelBtn = document.getElementById('active-trip-cancel-btn');

    const fromDataset = cancelBtn ? Number(cancelBtn.dataset.tripId || 0) : 0;
    if (fromDataset > 0) {
        return fromDataset;
    }

    const rawText = tripIdEl ? String(tripIdEl.textContent || '').replace(/[^\d]/g, '') : '';
    const parsed = Number(rawText || 0);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
}

function setRideOffersAlert(message, type) {
    if (typeof showPassengerRideAlert === 'function') {
        showPassengerRideAlert(message, type);
        return;
    }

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

function setRideOffersLoading(isLoading) {
    if (typeof setPassengerRideLoading === 'function') {
        setPassengerRideLoading(isLoading);
        return;
    }

    const loadingEl = document.getElementById('passenger-loading');
    if (loadingEl) loadingEl.hidden = !isLoading;
}

function formatOfferRating(rating) {
    if (rating === null || rating === undefined || rating === '') {
        return '—';
    }
    const num = Number(rating);
    return Number.isFinite(num) ? num.toFixed(1) : '—';
}

function formatOfferFare(fare) {
    if (fare === null || fare === undefined || fare === '') {
        return '—';
    }
    const num = Number(fare);
    return Number.isFinite(num) ? num.toFixed(2) : '—';
}

function renderDriverOffers(offers, tripId) {
    const wrapper = document.getElementById('driver-offers-wrapper');
    const tbody = document.getElementById('driver-offers-body');
    if (!wrapper || !tbody) return;

    tbody.innerHTML = '';

    if (!Array.isArray(offers) || offers.length === 0) {
        wrapper.hidden = true;
        return;
    }

    const numericTripId = Number(tripId || getCurrentActiveTripId() || 0);

    offers.forEach(function (offer) {
        const offerId = offer.offer_id ?? offer.id ?? '';
        const status = String(offer.status || 'pending').toLowerCase();
        const tr = document.createElement('tr');
        tr.dataset.offerId = String(offerId);
        tr.dataset.driverId = String(offer.driver_id ?? '');

        const vehicle = offer.vehicle_model || offer.vehicle || '—';
        const plate = offer.vehicle_plate || offer.plate || '—';
        const fare = offer.driver_proposed_fare ?? offer.driver_fare;

        const cells = [
            offer.driver_name || '—',
            vehicle,
            plate,
            formatOfferRating(offer.rating),
            status.replace(/_/g, ' ').toUpperCase(),
            formatOfferFare(fare)
        ];

        cells.forEach(function (text) {
            const td = document.createElement('td');
            td.textContent = text;
            tr.appendChild(td);
        });

        const actionTd = document.createElement('td');
        const acceptBtn = document.createElement('button');
        acceptBtn.type = 'button';
        acceptBtn.className = 'btn btn-primary';
        acceptBtn.textContent = status === 'accepted' ? 'Accepted' : 'Accept Offer';
        acceptBtn.dataset.action = 'accept-offer';
        acceptBtn.dataset.tripId = String(numericTripId);
        acceptBtn.dataset.offerId = String(offerId);
        acceptBtn.disabled = status !== 'pending' || !offerId || !numericTripId;
        acceptBtn.addEventListener('click', function () {
            acceptDriverOffer(numericTripId, offerId);
        });
        actionTd.appendChild(acceptBtn);
        tr.appendChild(actionTd);

        tbody.appendChild(tr);
    });

    wrapper.hidden = false;
}

async function loadRideOffers(tripId) {
    const numericTripId = Number(tripId || 0);
    if (!numericTripId) {
        renderDriverOffers([], 0);
        return;
    }

    try {
        const url = '../index.php/api/passenger/rides/offers?trip_id=' + encodeURIComponent(numericTripId);
        const res = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin'
        });

        if (res.status === 401 || res.status === 403) {
            window.location.href = 'login.php';
            return;
        }

        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.success) {
            renderDriverOffers([], numericTripId);
            return;
        }

        const offers = Array.isArray(data.offers)
            ? data.offers
            : (Array.isArray(data.data) ? data.data : []);

        renderDriverOffers(offers, numericTripId);
    } catch (err) {
        renderDriverOffers([], numericTripId);
    }
}

async function acceptDriverOffer(tripId, offerId) {
    const numericTripId = Number(tripId || 0);
    const numericOfferId = Number(offerId || 0);
    if (!numericTripId || !numericOfferId) return;

    setRideOffersLoading(true);
    setRideOffersAlert('', '');

    try {
        const res = await fetch('../index.php/api/passenger/rides/offers/accept', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                trip_id: numericTripId,
                offer_id: numericOfferId
            })
        });

        if (res.status === 401 || res.status === 403) {
            window.location.href = 'login.php';
            return;
        }

        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.success) {
            setRideOffersAlert((data && data.message) || 'Failed to accept offer.', 'error');
            return;
        }

        const payload = (data.data && typeof data.data === 'object') ? data.data : {};
        const updatedTrip = data.trip || payload.trip || null;
        const updatedOffers = Array.isArray(data.offers)
            ? data.offers
            : (Array.isArray(payload.offers) ? payload.offers : null);

        if (updatedTrip && typeof renderActivePassengerTrip === 'function') {
            renderActivePassengerTrip(updatedTrip);
        }

        if (updatedOffers) {
            renderDriverOffers(updatedOffers, numericTripId);
        } else {
            await loadRideOffers(numericTripId);
        }

        setRideOffersAlert(data.message || 'Driver offer accepted.', 'success');
    } catch (err) {
        setRideOffersAlert('Network error while accepting offer.', 'error');
    } finally {
        setRideOffersLoading(false);
    }
}
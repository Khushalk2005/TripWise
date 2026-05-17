/**
 * TripWise JavaScript - UI Interactions, Dynamic Features & Location Tracking
 */

// ============================================================
// GOOGLE MAPS INTEGRATION
// ============================================================
function initMap(destination) {
    const mapEl = document.getElementById('map');
    if (!mapEl) return;

    // If Google Maps isn't loaded, placeholder is shown by HTML
    if (typeof google === 'undefined' || !google.maps) {
        console.log('Google Maps API not loaded');
        return;
    }

    const defaultCenter = { lat: 48.8566, lng: 2.3522 }; // Paris default
    const map = new google.maps.Map(mapEl, {
        zoom: 12,
        center: defaultCenter,
        styles: [
            { elementType: 'geometry', stylers: [{ color: '#f5f5f5' }] },
            { elementType: 'labels.icon', stylers: [{ visibility: 'off' }] },
            { elementType: 'labels.text.fill', stylers: [{ color: '#616161' }] },
            { elementType: 'labels.text.stroke', stylers: [{ color: '#f5f5f5' }] },
            { featureType: 'administrative.land_parcel', stylers: [{ color: '#bdbdbd' }] },
            { featureType: 'poi', stylers: [{ color: '#eeeeee' }] },
            { featureType: 'road', stylers: [{ color: '#ffffff' }] },
            { featureType: 'water', stylers: [{ color: '#c9c9c9' }] }
        ]
    });

    // Try to geocode destination
    if (destination) {
        const geocoder = new google.maps.Geocoder();
        geocoder.geocode({ address: destination }, (results, status) => {
            if (status === 'OK' && results[0]) {
                map.setCenter(results[0].geometry.location);
                new google.maps.Marker({
                    map: map,
                    position: results[0].geometry.location,
                    animation: google.maps.Animation.DROP,
                    title: destination
                });
            }
        });
    }

    // If on trip page with trip_id, also fetch member locations
    const tripIdEl = document.getElementById('trip_id');
    if (tripIdEl) {
        fetchMemberLocations(map, tripIdEl.value);
    }
}

// Fetch and display member locations on map
async function fetchMemberLocations(map, tripId) {
    try {
        const response = await fetch(`api/fetch_location.php?trip_id=${tripId}`);
        const data = await response.json();
        if (data.success && data.locations) {
            const colors = ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#3b82f6', '#ef4444'];
            data.locations.forEach((loc, i) => {
                new google.maps.Marker({
                    map: map,
                    position: { lat: parseFloat(loc.latitude), lng: parseFloat(loc.longitude) },
                    title: loc.member_name,
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 10,
                        fillColor: colors[i % colors.length],
                        fillOpacity: 1,
                        strokeWeight: 2,
                        strokeColor: '#fff'
                    }
                });
            });
        }
    } catch (err) {
        console.error('Failed to fetch member locations:', err);
    }
}

// ============================================================
// LOCATION TRACKING - Browser Geolocation
// ============================================================
function startLocationTracking(tripId, memberName) {
    if (!navigator.geolocation) {
        console.log('Geolocation not supported by this browser');
        return;
    }

    // Update location immediately
    updateLocation(tripId, memberName);

    // Then update every 30 seconds
    setInterval(() => {
        updateLocation(tripId, memberName);
    }, 30000);
}

function updateLocation(tripId, memberName) {
    navigator.geolocation.getCurrentPosition(
        (position) => {
            const data = new FormData();
            data.append('trip_id', tripId);
            data.append('member_name', memberName);
            data.append('latitude', position.coords.latitude);
            data.append('longitude', position.coords.longitude);

            fetch('api/update_location.php', {
                method: 'POST',
                body: data
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    console.log('Location updated');
                }
            })
            .catch(err => console.error('Location update failed:', err));
        },
        (error) => {
            console.error('Geolocation error:', error.message);
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
    );
}

// ============================================================
// AJAX HELPERS
// ============================================================
async function addExpenseAjax(tripId, formData) {
    try {
        const response = await fetch(`add_expense.php?trip_id=${tripId}`, {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            window.location.reload();
        } else {
            alert('Failed to add expense: ' + (data.message || 'Unknown error'));
        }
    } catch (err) {
        console.error('AJAX error:', err);
    }
}

async function loadBalances(tripId) {
    try {
        const response = await fetch(`get_balances.php?trip_id=${tripId}`);
        const data = await response.json();
        if (data.success && data.balances) {
            const container = document.getElementById('balances');
            if (container) {
                container.innerHTML = data.balances.map(b => `
                    <div class="balance-card ${b.amount >= 0 ? 'owed' : 'owes'}">
                        <h4>${escapeHtml(b.member)}</h4>
                        <div class="amount">${b.amount >= 0 ? '+' : ''}₹${parseFloat(b.amount).toFixed(2)}</div>
                    </div>
                `).join('');
            }
        }
    } catch (err) {
        console.error('Failed to load balances:', err);
    }
}

// ============================================================
// UTILITIES
// ============================================================
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    // Auto-start location tracking if on trip page
    const tripMap = document.getElementById('map');
    const tripIdInput = document.getElementById('trip_id');
    const userNameEl = document.getElementById('current_user_name');
    if (tripMap && tripIdInput && userNameEl) {
        startLocationTracking(tripIdInput.value, userNameEl.value);
    }
});


import L from 'leaflet';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';
import { translate } from './translate';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIconRetina,
    shadowUrl: markerShadow,
});

const tileAttribution = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>';
const defaultMapCenter = [14.5995, 120.9842];

function createMap(element, center, zoom = 15) {
    const map = L.map(element, { scrollWheelZoom: false }).setView(center, zoom);
    const status = element.querySelector('[data-map-status]');
    const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: tileAttribution,
        maxZoom: 19,
    }).addTo(map);
    let hasLoadedTile = false;

    tiles.on('tileload', () => {
        hasLoadedTile = true;
        if (status) {
            status.hidden = true;
        }
    });
    tiles.on('tileerror', () => {
        if (status && !hasLoadedTile) {
            status.hidden = false;
            status.textContent = translate('Map tiles could not be loaded. Check your internet connection.');
        }
    });

    return map;
}

function addListingPopup(marker, listing) {
    const content = document.createElement('div');
    const link = document.createElement('a');
    const details = document.createElement('p');
    const locationNote = document.createElement('p');

    link.href = listing.url;
    link.textContent = listing.title;
    link.className = 'font-semibold text-[#123f42] underline';
    details.textContent = `${listing.neighborhood} · ₱${Number(listing.minimum_rent).toLocaleString()} / ${translate('month')}`;
    details.className = 'mt-1 text-sm text-[#40575a]';
    content.append(link, details);

    if (listing.approximate) {
        locationNote.textContent = translate('Approximate area only');
        locationNote.className = 'mt-1 text-xs text-[#52676a]';
        content.append(locationNote);
    }

    marker.bindPopup(content);
}

function createPriceMarker(listing) {
    const price = document.createElement('span');
    const label = `${listing.title}, ₱${Number(listing.minimum_rent).toLocaleString()} / ${translate('month')}`;

    price.className = 'map-price';
    price.textContent = `₱${Number(listing.minimum_rent).toLocaleString()}`;
    const marker = L.marker([listing.latitude, listing.longitude], {
        icon: L.divIcon({ className: 'map-price-anchor', html: price, iconSize: [0, 0], popupAnchor: [0, -34] }),
        riseOnHover: true,
        title: listing.title,
    });
    marker.on('add', () => marker.getElement().setAttribute('aria-label', label));

    return marker;
}

/**
 * Highlight the matching card with its price pin, whichever of the two is pointed at.
 */
function linkMarkerToCard(marker, listing) {
    const card = document.querySelector(`[data-listing-id="${listing.id}"]`);
    const highlight = (isOn) => {
        const isHighlighted = isOn || marker.isPopupOpen();
        card?.classList.toggle('is-highlighted', isHighlighted);
        marker.getElement()?.classList.toggle('is-highlighted', isHighlighted);
        marker.setZIndexOffset(isHighlighted ? 1000 : 0);
    };

    marker.on('mouseover', () => highlight(true));
    marker.on('mouseout', () => highlight(false));
    marker.on('popupopen', () => {
        highlight(true);
        card?.scrollIntoView({
            block: 'nearest',
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    });
    marker.on('popupclose', () => highlight(false));
    card?.addEventListener('pointerenter', () => highlight(true));
    card?.addEventListener('pointerleave', () => highlight(false));
    card?.addEventListener('focusin', () => highlight(true));
    card?.addEventListener('focusout', () => highlight(false));
}

document.querySelectorAll('[data-listing-map]').forEach((element) => {
    const listings = JSON.parse(element.dataset.listings);
    const map = createMap(element, listings.length
        ? [listings[0].latitude, listings[0].longitude]
        : defaultMapCenter);
    const markers = listings.map((listing) => {
        const marker = createPriceMarker(listing).addTo(map);
        addListingPopup(marker, listing);
        linkMarkerToCard(marker, listing);

        return marker;
    });
    const showAllMarkers = () => {
        if (markers.length > 1) {
            map.fitBounds(L.featureGroup(markers).getBounds().pad(0.15));
        }
    };

    showAllMarkers();
    let wasHidden = element.clientWidth === 0;
    element._tahanapMap = map;
    element._tahanapShow = () => {
        map.invalidateSize();
        if (wasHidden) {
            wasHidden = false;
            showAllMarkers();
        }
    };
});

document.querySelectorAll('[data-detail-map]').forEach((element) => {
    const location = JSON.parse(element.dataset.location);
    const map = createMap(element, [location.latitude, location.longitude]);
    const marker = L.marker([location.latitude, location.longitude], {
        alt: translate(location.approximate ? 'Approximate listing location' : 'Listing location'),
        title: translate(location.approximate ? 'Approximate listing location' : 'Listing location'),
    }).addTo(map);
    const popup = document.createElement('p');

    popup.textContent = location.approximate ? translate('Approximate area only') : location.address;
    marker.bindPopup(popup);
    element._tahanapMap = map;
});

document.querySelectorAll('[data-map-picker]').forEach((element) => {
    const latitudeInput = document.getElementById(element.dataset.latitudeInput);
    const longitudeInput = document.getElementById(element.dataset.longitudeInput);
    const latitude = Number(latitudeInput.value);
    const longitude = Number(longitudeInput.value);
    const hasCoordinates = latitudeInput.value.trim() !== ''
        && longitudeInput.value.trim() !== ''
        && Number.isFinite(latitude)
        && Number.isFinite(longitude)
        && Math.abs(latitude) <= 90
        && Math.abs(longitude) <= 180;
    const initialCoordinates = hasCoordinates
        ? [latitude, longitude]
        : defaultMapCenter;
    const map = createMap(element, initialCoordinates, hasCoordinates ? 16 : 12);
    const marker = L.marker(initialCoordinates, {
        alt: translate('Listing pin; drag to adjust its location'),
        draggable: true,
        title: translate('Drag to adjust the listing location'),
    }).addTo(map);

    function updateInputs(coordinates) {
        latitudeInput.value = coordinates.lat.toFixed(7);
        longitudeInput.value = coordinates.lng.toFixed(7);
        latitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
        longitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
        latitudeInput.dispatchEvent(new Event('change', { bubbles: true }));
        longitudeInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    map.on('click', (event) => {
        marker.setLatLng(event.latlng);
        updateInputs(event.latlng);
    });
    marker.on('dragend', () => updateInputs(marker.getLatLng()));

    function movePinFromInputs() {
        const latitude = Number(latitudeInput.value);
        const longitude = Number(longitudeInput.value);
        if (!latitudeInput.value.trim() || !longitudeInput.value.trim()
            || !Number.isFinite(latitude) || !Number.isFinite(longitude)
            || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
            return;
        }

        const coordinates = [latitude, longitude];
        marker.setLatLng(coordinates);
        map.panTo(coordinates);
    }

    latitudeInput.addEventListener('change', movePinFromInputs);
    longitudeInput.addEventListener('change', movePinFromInputs);
    element._tahanapMap = map;
    element._tahanapShow = () => {
        map.invalidateSize();
        map.setView(marker.getLatLng(), map.getZoom(), { animate: false });
    };
});

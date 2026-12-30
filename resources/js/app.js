

import Alpine from 'alpinejs';
import L from 'leaflet';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';
import 'pannellum';
import 'pannellum/build/pannellum.css';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIconRetina,
    shadowUrl: markerShadow,
});

gsap.registerPlugin(ScrollTrigger);

window.Alpine = Alpine;

const translations = JSON.parse(document.getElementById('js-translations')?.textContent ?? '{}');
const translate = (text) => translations[text] ?? text;

/**
 * Photo carousel: the open photo is column 0 and the rest get narrower to its right.
 * A step adds cards to one end of the strip; settle() trims it once the movement ends.
 */
Alpine.data('photoCarousel', (slides) => {
    const visible = Math.min(slides.length, 7);
    const slats = Math.max(visible - 4, 0);
    const gaps = Math.min(visible, 4) - 1;
    const shares = [0, 0.61, 0.3, 0.15];
    const stretched = [0, 0.71, 0.4, 0.25];
    const squeezed = [0, 0.59, 0.28, 0.13];
    const room = `(100cqi - var(--carousel-hero) - ${gaps} * var(--carousel-gap) - ${slats * 2} * var(--carousel-slat))`;
    const openWidth = (others) => `calc(var(--carousel-hero) + ${room} * ${(1 - others).toFixed(2)})`;
    const wrap = (index) => ((index % slides.length) + slides.length) % slides.length;
    let nextKey = 0;
    let timer = null;
    const makeCard = (slide) => ({ key: nextKey++, slide: wrap(slide) });

    return {
        slides,
        cards: Array.from({ length: visible }, (_, index) => makeCard(index)),
        column: 0,
        hover: -1,
        still: false,
        touchX: null,
        isFull: false,
        get open() {
            return this.cards[-this.column].slide;
        },
        step(by) {
            clearTimeout(timer);
            if (by > 0) {
                const last = this.cards[this.cards.length - 1].slide;
                this.cards.push(...Array.from({ length: by }, (_, index) => makeCard(last + 1 + index)));
                this.column -= by;
            } else {
                this.settle();
                this.cards.unshift(makeCard(this.cards[0].slide - 1));
                this.column = -1;
                this.moveWithoutAnimation(() => { this.column = 0; });
            }
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            timer = setTimeout(() => this.settle(), reduced ? 0 : 1020);
        },
        choose(column, isRepeatClick) {
            this.$refs.row.focus({ preventScroll: true });
            if (column > 0) {
                this.step(column);
            } else if (column === 0 && ! isRepeatClick) {
                this.showFull();
            }
        },
        showFull() {
            this.isFull = true;
            this.$refs.fullPhoto.showModal();
        },
        startSwipe(event) {
            const isZoomed = (window.visualViewport?.scale ?? 1) > 1.05;
            this.touchX = event.touches.length === 1 && ! isZoomed ? event.touches[0].clientX : null;
        },
        endSwipe(event) {
            if (this.touchX === null) {
                return;
            }
            const distance = event.changedTouches[0].clientX - this.touchX;
            this.touchX = null;
            if (Math.abs(distance) > 40) {
                if (event.cancelable) {
                    event.preventDefault();
                }
                this.step(distance < 0 ? 1 : -1);
            }
        },
        settle() {
            this.cards = this.cards.slice(-this.column, visible - this.column);
            this.column = 0;
            this.moveWithoutAnimation();
        },
        moveWithoutAnimation(afterwards = () => {}) {
            this.still = true;
            this.$nextTick(() => {
                this.$refs.strip.getBoundingClientRect();
                this.still = false;
                afterwards();
            });
        },
        widthOf(column) {
            if (column < 0 || column > 3 || column >= visible) {
                return 'var(--carousel-slat)';
            }
            const isHovering = this.hover >= 0 && this.hover < Math.min(visible, 4);
            const shareOf = (index) => (! isHovering ? shares : this.hover === index ? stretched : squeezed)[index];
            if (column > 0) {
                return `calc(${room} * ${shareOf(column)})`;
            }

            return openWidth([1, 2, 3].filter((index) => index < visible).reduce((sum, index) => sum + shareOf(index), 0));
        },
        panelStyle(place) {
            const column = place + this.column;

            return {
                width: this.widthOf(column),
                marginLeft: place === 0 ? '0px' : `var(${column < 4 ? '--carousel-gap' : '--carousel-slat'})`,
            };
        },
        stripStyle() {
            const others = squeezed.slice(1, visible).reduce((sum, share) => sum + share, 0);

            return {
                '--carousel-picture': openWidth(others),
                transform: `translateX(calc(${this.column} * (var(--carousel-slat) + var(--carousel-gap))))`,
            };
        },
    };
});

Alpine.start();

document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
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

document.querySelectorAll('[data-listing-map]').forEach((element) => {
    const listings = JSON.parse(element.dataset.listings);
    const map = createMap(element, listings.length
        ? [listings[0].latitude, listings[0].longitude]
        : defaultMapCenter);
    const markers = listings.map((listing) => {
        const marker = L.marker([listing.latitude, listing.longitude], {
            alt: listing.title,
            title: listing.title,
        }).addTo(map);
        addListingPopup(marker, listing);

        return marker;
    });

    if (markers.length > 1) {
        map.fitBounds(L.featureGroup(markers).getBounds().pad(0.15));
    }

    element._tahanapMap = map;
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
});

const photosInput = document.querySelector('[data-max-total-megabytes]');
if (photosInput) {
    const uploadInputs = [...photosInput.form.querySelectorAll('[data-upload-input]')];
    const uploadError = photosInput.form.querySelector('[data-upload-size-error]');
    const maxMegabytes = Number(photosInput.dataset.maxTotalMegabytes);
    const checkUploadSize = () => {
        const totalBytes = uploadInputs
            .flatMap((input) => [...input.files])
            .reduce((total, file) => total + file.size, 0);
        const message = totalBytes > maxMegabytes * 1024 * 1024
            ? translate('These files total :size MB. Choose up to :max MB per save.')
                .replace(':size', (totalBytes / 1024 / 1024).toFixed(1))
                .replace(':max', maxMegabytes)
            : '';

        photosInput.setCustomValidity(message);
        uploadError.textContent = message;
    };

    uploadInputs.forEach((input) => input.addEventListener('change', checkUploadSize));
}

document.querySelectorAll('[data-panorama]').forEach((element) => {
    const viewer = window.pannellum?.viewer;
    if (typeof viewer !== 'function') {
        throw new Error('The Pannellum viewer is unavailable.');
    }

    viewer(element, {
        type: 'equirectangular',
        panorama: element.dataset.panorama,
        autoLoad: true,
        showControls: true,
        showFullscreenCtrl: true,
        keyboardZoom: true,
    });
});

document.querySelectorAll('[data-map-view-button]').forEach((button) => {
    button.addEventListener('click', () => {
        const activeView = button.dataset.mapViewButton;
        document.querySelectorAll('[data-map-view-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.mapViewPanel !== activeView);
        });
        document.querySelectorAll('[data-map-view-button]').forEach((viewButton) => {
            viewButton.setAttribute('aria-pressed', String(viewButton === button));
        });

        if (activeView === 'map') {
            const mapElement = document.querySelector('[data-listing-map]');
            window.setTimeout(() => mapElement?._tahanapMap?.invalidateSize(), 0);
        }
    });
});

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const heroElements = document.querySelectorAll('[data-hero-reveal]');
    if (heroElements.length > 0) {
        gsap.from(heroElements, {
            autoAlpha: 0,
            y: 18,
            duration: 0.45,
            stagger: 0.07,
            ease: 'power2.out',
        });
    }

    document.querySelectorAll('[data-scroll-reveal]').forEach((element) => {
        gsap.from(element, {
            autoAlpha: 0,
            y: 16,
            duration: 0.45,
            ease: 'power2.out',
            scrollTrigger: {
                trigger: element,
                start: 'top 88%',
                once: true,
            },
        });
    });

    document.querySelectorAll('[data-card-stagger]').forEach((container) => {
        const cards = container.querySelectorAll('[data-animate-card]');
        if (cards.length > 0) {
            gsap.from(cards, {
                autoAlpha: 0,
                y: 12,
                duration: 0.38,
                stagger: 0.055,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: container,
                    start: 'top 90%',
                    once: true,
                },
            });
        }
    });

    document.querySelectorAll('[data-animate-card]').forEach((card) => {
        const lift = (y) => gsap.to(card, {
            y,
            duration: 0.2,
            ease: 'power2.out',
            overwrite: 'auto',
        });

        card.addEventListener('pointerenter', () => lift(-4));
        card.addEventListener('pointerleave', () => lift(0));
        card.addEventListener('focusin', () => lift(-4));
        card.addEventListener('focusout', (event) => {
            if (!card.contains(event.relatedTarget)) {
                lift(0);
            }
        });
    });

    document.querySelectorAll('[data-favorite-button]').forEach((button) => {
        button.addEventListener('click', () => {
            gsap.fromTo(button, { scale: 0.94 }, {
                scale: 1,
                duration: 0.22,
                ease: 'back.out(2)',
            });
        });
    });
}

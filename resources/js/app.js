

import Alpine from 'alpinejs';
import L from 'leaflet';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';
import 'pannellum';
import 'pannellum/build/pannellum.css';
import { gsap } from 'gsap';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIconRetina,
    shadowUrl: markerShadow,
});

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

/**
 * Listing form: shows one step at a time and checks each step before moving on.
 * Without JavaScript every step stays visible as one long form.
 */
Alpine.data('listingForm', ({ canSaveEarly, labels }) => ({
    step: 0,
    isReady: false,
    stepLabels: labels.steps,
    review: { title: '', description: '', address: '', pin: '', amenities: '', photos: '' },
    init() {
        const form = this.$root;
        const sections = this.sections();
        const target = document.getElementById(window.location.hash.slice(1));
        const failedStep = sections.findIndex((section) => section.querySelector('[data-input-error]'));
        const linkedStep = target ? sections.findIndex((section) => section.contains(target)) : -1;

        form.noValidate = true;
        ['latitude', 'longitude'].forEach((name) => form.elements[name].addEventListener('input', () => this.showPinError('')));
        this.step = failedStep >= 0 ? failedStep : Math.max(linkedStep, 0);
        this.isReady = true;
        if (failedStep < 0 && linkedStep >= 0) {
            this.$nextTick(() => target.scrollIntoView({ block: 'center' }));
        }
    },
    sections() {
        return [...this.$root.querySelectorAll('[data-form-step]')];
    },
    invalidControl(step) {
        return [...this.sections()[step].querySelectorAll('input, select, textarea')].find((control) => !control.checkValidity());
    },
    goTo(step) {
        const reviewStep = this.stepLabels.length - 1;
        for (let index = this.step; index < step; index++) {
            if (index < reviewStep && this.invalidControl(index)) {
                this.showProblem(index);

                return;
            }
        }
        if (step === reviewStep) {
            this.fillReview();
        }
        this.showStep(step);
    },
    showStep(step) {
        this.step = step;
        this.$nextTick(() => {
            this.$root.querySelector('[data-map-picker]')._tahanapShow?.();
            if (this.$root.getBoundingClientRect().top < 0) {
                this.$root.scrollIntoView();
            }
        });
    },
    showProblem(step) {
        this.showStep(step);
        this.$nextTick(() => {
            const control = this.invalidControl(step);
            const coordinates = control?.closest('[data-coordinates]');
            if (coordinates && !coordinates.open) {
                this.showPinError(labels.pinMissing);
                this.$root.querySelector('[data-map-picker]').scrollIntoView({ block: 'center' });
            } else {
                control?.reportValidity();
            }
        });
    },
    showPinError(message) {
        this.$root.querySelector('[data-pin-error]').textContent = message;
    },
    fillReview() {
        const fields = this.$root.elements;
        const amenities = [...this.$root.querySelectorAll('[name="amenities[]"]:checked')].map((input) => input.closest('label').textContent.trim());
        const photos = [...fields.photos.files, ...fields.tour_image.files].map((file) => file.name);

        this.review = {
            title: fields.title.value,
            description: fields.description.value,
            address: `${fields.address.value}, ${fields.neighborhood.value}`,
            pin: labels.pinSet,
            amenities: amenities.join(', ') || labels.none,
            photos: photos.join('\n') || labels.none,
        };
    },
    submit(event) {
        const reviewStep = this.stepLabels.length - 1;
        if (!canSaveEarly && this.step < reviewStep) {
            event.preventDefault();
            this.goTo(this.step + 1);

            return;
        }
        const problemStep = this.sections().findIndex((section, index) => this.invalidControl(index));
        if (problemStep >= 0) {
            event.preventDefault();
            this.showProblem(problemStep);
        }
    },
}));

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

    const previews = photosInput.form.querySelector('[data-photo-previews]');
    const previewTemplate = photosInput.form.querySelector('[data-photo-preview-template]');
    const showPreviews = () => {
        previews.querySelectorAll('img').forEach((image) => URL.revokeObjectURL(image.src));
        previews.replaceChildren(...[...photosInput.files].map((file) => {
            const preview = previewTemplate.content.cloneNode(true);
            const removeButton = preview.querySelector('button');

            preview.querySelector('img').src = URL.createObjectURL(file);
            preview.querySelector('p').textContent = file.name;
            removeButton.setAttribute('aria-label', removeButton.dataset.label.replace(':name', () => file.name));
            removeButton.addEventListener('click', () => {
                const remaining = new DataTransfer();
                [...photosInput.files].filter((other) => other !== file).forEach((other) => remaining.items.add(other));
                photosInput.files = remaining.files;
                photosInput.dispatchEvent(new Event('change', { bubbles: true }));
                photosInput.focus();
            });

            return preview;
        }));
    };

    photosInput.addEventListener('change', showPreviews);
}

const contactBar = document.querySelector('[data-contact-bar]');
const contactSection = document.getElementById('contact');
if (contactBar && contactSection) {
    const bottomNav = document.querySelector('[data-bottom-nav]');
    bottomNav.inert = true;
    new IntersectionObserver(([entry]) => {
        contactBar.classList.toggle('hidden', entry.isIntersecting);
        bottomNav.inert = !entry.isIntersecting;
    }, { rootMargin: '0px 0px -80px 0px' }).observe(contactSection);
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
            window.setTimeout(() => mapElement?._tahanapShow?.(), 0);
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

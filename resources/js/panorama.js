import 'pannellum';
import 'pannellum/build/pannellum.css';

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

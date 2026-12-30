import { gsap } from 'gsap';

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

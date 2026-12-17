// GSAP and ScrollTrigger Animations for Premium 3D Overhaul
const isMobile = window.innerWidth < 768 || 'ontouchstart' in window;

try {
    gsap.registerPlugin(ScrollTrigger, ScrollToPlugin);
} catch (e) {
    console.warn("GSAP Plugins missing: " + e.message);
}

document.addEventListener('DOMContentLoaded', () => {
    try {
        console.log("Initializing Animations...");

        // Reveal Animations - Only on desktop
        if (!isMobile) {
            const revealElements = document.querySelectorAll('.reveal');

            if (revealElements.length > 0) {
                revealElements.forEach((el) => {
                    gsap.set(el, { y: 50, opacity: 0, visibility: 'hidden' });

                    gsap.to(el, {
                        scrollTrigger: {
                            trigger: el,
                            start: "top 90%",
                            toggleActions: "play none none none"
                        },
                        y: 0,
                        opacity: 1,
                        visibility: 'visible',
                        duration: 0.6,
                        ease: "power2.out"
                    });
                });
            }
        } else {
            // On mobile, just show elements immediately
            document.querySelectorAll('.reveal').forEach(el => el.style.opacity = 1);
        }

        // Glass Card Parallax - Desktop only
        if (!isMobile) {
            const cards = document.querySelectorAll('.glass-card');
            cards.forEach(card => {
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;

                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;

                    const rotateX = (y - centerY) / 25;
                    const rotateY = (centerX - x) / 25;

                    gsap.to(card, {
                        rotateX: rotateX,
                        rotateY: rotateY,
                        duration: 0.2,
                        ease: "power1.out",
                        transformPerspective: 1000
                    });

                    const percentX = (x / rect.width) * 100;
                    const percentY = (y / rect.height) * 100;
                    card.style.background = `radial-gradient(circle at ${percentX}% ${percentY}%, rgba(255,255,255,0.1), rgba(255,255,255,0.01))`;
                });

                card.addEventListener('mouseleave', () => {
                    gsap.to(card, {
                        rotateX: 0,
                        rotateY: 0,
                        duration: 0.5,
                        ease: "power2.out"
                    });
                    card.style.background = '';
                });
            });
        }

    } catch (err) {
        console.error("Animation Error:", err);
        document.querySelectorAll('.reveal').forEach(el => el.style.opacity = 1);
    }
});

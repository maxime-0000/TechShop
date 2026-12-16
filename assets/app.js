import "./stimulus_bootstrap.js";
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import "./styles/app.css";

// Fonctions de nettoyage des carrousels actuellement actifs
const carouselCleanups = [];

function initCarousel(carousel) {
    // Déjà initialisé : on ne branche pas deux fois les écouteurs
    if (carousel.dataset.carouselReady) {
        return;
    }

    const slides = [...carousel.querySelectorAll("[data-carousel-slide]")];
    const previousButton = carousel.querySelector("[data-carousel-previous]");
    const nextButton = carousel.querySelector("[data-carousel-next]");
    const toggleButton = carousel.querySelector("[data-carousel-toggle]");
    if (slides.length < 2 || !previousButton || !nextButton || !toggleButton) {
        return;
    }

    const currentSlideLabel = carousel.querySelector("[data-carousel-current]");
    const toggleIcon = carousel.querySelector("[data-carousel-toggle-icon]");
    const prefersReducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    // Permet de retirer d'un coup tous les écouteurs de ce carrousel
    const controller = new AbortController();
    const { signal } = controller;

    let currentIndex = 0;
    let isPaused = prefersReducedMotion;
    let isHovering = false;
    let isFocused = false;
    let autoplayTimer;

    carousel.dataset.carouselReady = "true";

    const showSlide = (index) => {
        currentIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === currentIndex;
            slide.toggleAttribute("inert", !isActive);
            slide.classList.toggle("is-active", isActive);
            slide.setAttribute("aria-hidden", String(!isActive));
        });

        currentSlideLabel.textContent = String(currentIndex + 1);
    };

    const stopAutoplay = () => {
        window.clearInterval(autoplayTimer);
        autoplayTimer = undefined;
    };

    const destroy = () => {
        stopAutoplay();
        controller.abort();
        delete carousel.dataset.carouselReady;
    };

    const startAutoplay = () => {
        stopAutoplay();

        if (!isPaused && !isHovering && !isFocused && !document.hidden) {
            autoplayTimer = window.setInterval(() => {
                // La page a changé (Turbo) : ce carrousel n'existe plus
                if (!carousel.isConnected) {
                    destroy();
                    return;
                }
                showSlide(currentIndex + 1);
            }, 5000);
        }
    };

    const updateToggle = () => {
        toggleButton.setAttribute("aria-pressed", String(isPaused));
        toggleButton.setAttribute(
            "aria-label",
            isPaused
                ? "Reprendre le carrousel"
                : "Mettre le carrousel en pause",
        );
        toggleIcon.textContent = isPaused ? "▶" : "Ⅱ";
    };

    previousButton.addEventListener(
        "click",
        () => {
            showSlide(currentIndex - 1);
            startAutoplay();
        },
        { signal },
    );

    nextButton.addEventListener(
        "click",
        () => {
            showSlide(currentIndex + 1);
            startAutoplay();
        },
        { signal },
    );

    toggleButton.addEventListener(
        "click",
        () => {
            isPaused = !isPaused;
            updateToggle();
            startAutoplay();
        },
        { signal },
    );

    carousel.addEventListener(
        "mouseenter",
        () => {
            isHovering = true;
            stopAutoplay();
        },
        { signal },
    );
    carousel.addEventListener(
        "mouseleave",
        () => {
            isHovering = false;
            startAutoplay();
        },
        { signal },
    );
    carousel.addEventListener(
        "focusin",
        () => {
            isFocused = true;
            stopAutoplay();
        },
        { signal },
    );
    carousel.addEventListener(
        "focusout",
        (event) => {
            if (!carousel.contains(event.relatedTarget)) {
                isFocused = false;
                startAutoplay();
            }
        },
        { signal },
    );
    document.addEventListener(
        "visibilitychange",
        () => {
            if (!carousel.isConnected) {
                destroy();
                return;
            }
            startAutoplay();
        },
        { signal },
    );

    showSlide(0);
    updateToggle(); // remet l'état du bouton pause à jour (utile si la page vient du cache Turbo)
    startAutoplay();

    carouselCleanups.push(destroy);
}

function initCarousels() {
    document.querySelectorAll("[data-product-carousel]").forEach(initCarousel);
}

// Avant que Turbo mette la page en cache : on retire écouteurs et minuteurs
function destroyCarousels() {
    carouselCleanups.splice(0).forEach((destroy) => destroy());
}

// Premier chargement de la page
initCarousels();

// Chaque navigation Turbo (aller sur une autre page puis revenir à l'accueil)
document.addEventListener("turbo:load", initCarousels);
document.addEventListener("turbo:before-cache", destroyCarousels);

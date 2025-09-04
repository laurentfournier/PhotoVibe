/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './bootstrap.js';
import './styles/app.css';
import { Application } from "@hotwired/stimulus"
import "@hotwired/turbo"                       // active Turbo Drive

// Démarrer Stimulus
window.Stimulus = Application.start()

// (optionnel) Auto-chargement des controllers si tu utilises le bridge Symfony
// import { eagerLoadControllersFrom } from '@symfony/stimulus-bridge'
// eagerLoadControllersFrom('controllers', window.Stimulus)

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('img').forEach((img) => {
        // Disable context menu and drag events
        img.addEventListener('contextmenu', (e) => e.preventDefault());
        img.addEventListener('dragstart', (e) => e.preventDefault());

        // Basic long-press prevention
        let pressTimer;
        img.addEventListener('touchstart', (e) => {
            pressTimer = setTimeout(() => e.preventDefault(), 500);
        });
        img.addEventListener('touchend', () => {
            clearTimeout(pressTimer);
        });

        // Overlay transparent element
        const wrapper = document.createElement('div');
        wrapper.className = 'protected-image-wrapper';
        const overlay = document.createElement('div');
        overlay.className = 'protected-image-overlay';

        const parent = img.parentNode;
        if (parent) {
            parent.insertBefore(wrapper, img);
            wrapper.appendChild(img);
            wrapper.appendChild(overlay);
        }
    });
});

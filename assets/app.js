/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './bootstrap.js';
import './styles/app.css';
import "@hotwired/turbo"                       // active Turbo Drive

import { Application  } from "@hotwired/stimulus"
import MapController from './controllers/map_controller.js';

// Démarrer Stimulus
window.Stimulus = Application.start()

// (optionnel) Auto-chargement des controllers si tu utilises le bridge Symfony
// import { eagerLoadControllersFrom } from '@symfony/stimulus-bridge'
// eagerLoadControllersFrom('controllers', window.Stimulus)

// If you have Stimulus controllers under assets/controllers,
// you can auto-load them with the webpack helpers:
try {
  const { definitionsFromContext } = require('@hotwired/stimulus-webpack-helpers');
  const context = require.context('./controllers', true, /\.[jt]sx?$/);
  window.Stimulus.load(definitionsFromContext(context));
} catch (e) {
  // helpers optional; ignore if not installed
  // npm i @hotwired/stimulus-webpack-helpers --save-dev
  console.warn('Stimulus auto-loader not enabled:', e?.message || e);
}

window.Stimulus.register('map', MapController);

console.log('This log comes from assets/app.js - welcome to Encore! 🎉');

// ---- your DOMContentLoaded code stays the same ----
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('img').forEach((img) => {
    img.addEventListener('contextmenu', (e) => e.preventDefault());
    img.addEventListener('dragstart', (e) => e.preventDefault());

    let pressTimer;
    img.addEventListener('touchstart', (e) => {
      pressTimer = setTimeout(() => e.preventDefault(), 500);
    });
    img.addEventListener('touchend', () => {
      clearTimeout(pressTimer);
    });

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

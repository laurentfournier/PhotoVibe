import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
  connect() {
    const src = this.element.dataset.src;
    if (!src) {
      return;
    }
    if ('IntersectionObserver' in window) {
      this.observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            this.element.src = src;
            this.element.removeAttribute('data-src');
            this.observer.unobserve(this.element);
          }
        });
      });
      this.observer.observe(this.element);
    } else {
      this.element.src = src;
      this.element.removeAttribute('data-src');
    }
  }

  disconnect() {
    if (this.observer) {
      this.observer.disconnect();
    }
  }
}

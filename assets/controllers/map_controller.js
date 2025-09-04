// assets/controllers/map_controller.js
import { Controller } from '@hotwired/stimulus';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Leaflet icons for Webpack/Encore
import iconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import iconUrl from 'leaflet/dist/images/marker-icon.png';
import shadowUrl from 'leaflet/dist/images/marker-shadow.png';

// Remove the default method so Leaflet uses the provided URLs
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({ iconRetinaUrl, iconUrl, shadowUrl });

export default class extends Controller {
  static values = {
    center: Array,  // e.g., [lat, lng]
    zoom: Number,   // e.g., 13
    tiles: String,  // tile URL template
    attribution: String,
    photos: Array,
    watermarkWhite: String,
    watermarkBlack: String,
    registerDownloadUrl: String
  };

  async connect() {
    // Avoid initializing multiple times
    if (this.map || this.element._leaflet_id) {
      return;
    }

    // Ensure visible height
    if (getComputedStyle(this.element).height === '0px') {
      this.element.style.height = '420px';
    }

    // Map init
    let center;
    if (this.centerValue?.length === 2) {
      center = this.centerValue;
    } else if (Array.isArray(this.photosValue) && this.photosValue.length > 0) {
      center = await this.ensureCoords(this.photosValue[0].country, this.photosValue[0].city);
    }
    if (!center) center = [50.8503, 4.3517];

    const zoom = this.zoomValue || 12;
    const tiles = this.tilesValue || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    const attribution = this.attributionValue || '&copy; OpenStreetMap contributors';

    this.map = L.map(this.element, { closePopupOnClick: true }).setView(center, zoom);
    L.tileLayer(tiles, { attribution, maxZoom: 19 }).addTo(this.map);

    // Prepare modal elements and handlers
    this.downloadModal   = document.getElementById('downloadModal');
    this.downloadThumb   = document.getElementById('downloadThumbnail');
    this.cropContainer   = document.getElementById('cropContainer');
    this.cropImage       = document.getElementById('cropImage');
    this.cropSelect      = document.getElementById('cropSelect');
    this.mobileDownload  = document.getElementById('mobileDownloadBtn');
    this.shareEmail      = document.getElementById('shareEmail');
    this.shareFacebook   = document.getElementById('shareFacebook');
    this.shareInstagram  = document.getElementById('shareInstagram');
    this.shareTwitter    = document.getElementById('shareTwitter');

    this.onSizeButtonClick  = this.onSizeButtonClick.bind(this);
    this.onCropSelectChange = this.onCropSelectChange.bind(this);
    this.onMobileDownloadClick = this.onMobileDownloadClick.bind(this);

    this.sizeButtons = Array.from(document.querySelectorAll('.download-size'));
    if (this.sizeButtons) this.sizeButtons.forEach(btn => btn.addEventListener('click', this.onSizeButtonClick));
    if (this.cropSelect) this.cropSelect.addEventListener('change', this.onCropSelectChange);
    if (this.mobileDownload) this.mobileDownload.addEventListener('click', this.onMobileDownloadClick);

    // Initialize helpers and build markers
    this.cache = {};
    this.openPopups = [];
    await this.buildMarkers();
  }

  disconnect() {
    if (this.map) {
      this.map.off();
      this.map.remove();
      this.map = null;
    }
    // Detach modal handlers
    if (this.sizeButtons) this.sizeButtons.forEach(btn => btn.removeEventListener('click', this.onSizeButtonClick));
    if (this.cropSelect) this.cropSelect.removeEventListener('change', this.onCropSelectChange);
    if (this.mobileDownload) this.mobileDownload.removeEventListener('click', this.onMobileDownloadClick);
  }

  // ===== Map & Photos =====

  async buildMarkers() {
    const photos = Array.isArray(this.photosValue) ? this.photosValue : [];
    const grouped = {};
    const results = await Promise.all(photos.map(async photo => ({
      photo,
      coords: await this.ensureCoords(photo.country, photo.city)
    })));

    for (const { photo, coords } of results) {
      if (!coords) continue;
      const key = coords.join(',');
      if (!grouped[key]) grouped[key] = { coords, photos: [] };
      grouped[key].photos.push(photo);
    }
    const markerCoords = [];
    Object.values(grouped).forEach(group => {
      markerCoords.push(group.coords);
      const marker = L.marker(group.coords).addTo(this.map);
      marker.on('click', (e) => {
        e.originalEvent.stopPropagation();
        this.closePopups();
        const showPhotos = () => this.renderPhotoPopups(group);
        const targetZoom = 5;
        const center = this.map.getCenter();
        if (center.lat === group.coords[0] && center.lng === group.coords[1] && this.map.getZoom() === targetZoom) {
          showPhotos();
        } else {
          this.map.once('moveend', showPhotos);
          this.map.flyTo(group.coords, targetZoom);
        }
      });
    });

    if (markerCoords.length === 1) {
      this.map.setView(markerCoords[0], this.zoomValue || 12);
    } else if (markerCoords.length > 1) {
      const bounds = L.latLngBounds(markerCoords.map(c => L.latLng(c[0], c[1])));
      this.map.fitBounds(bounds);
    }
  }

  async ensureCoords(country, city) {
    const query = city ? `${city}, ${country}` : country;
    if (!query) return null;

    if (this.cache[query]) return this.cache[query];

    this.cache[query] = fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`)
      .then(resp => resp.json())
      .then(data => (data.length > 0 ? [parseFloat(data[0].lat), parseFloat(data[0].lon)] : null))
      .catch(() => null);

    return this.cache[query];
  }

  renderPhotoPopups(group) {
    const basePoint = this.map.project(group.coords);
    const selected = group.photos.slice().sort(() => Math.random() - 0.5).slice(0, 5);
    const placed = [];
    const overlaps = (a, b) => !(
      a.x + a.w <= b.x || a.x >= b.x + b.w || a.y + a.h <= b.y || a.y >= b.y + b.h
    );

    selected.forEach((p, idx) => {
      const originalWidth  = p.width || 150;
      const originalHeight = p.height || 150;
      const scale = Math.min(150 / originalWidth, 150 / originalHeight, 1);
      const w = originalWidth * scale;
      const h = originalHeight * scale;

      let angle = (idx / selected.length) * Math.PI * 2;
      let radius = 80;
      let offset, rect;

      do {
        offset = L.point(
          basePoint.x + Math.cos(angle) * radius,
          basePoint.y + Math.sin(angle) * radius
        );
        rect = { x: offset.x - w / 2, y: offset.y - h / 2, w, h };
        radius += 20;
        angle += Math.PI / 6;
      } while (placed.some(r => overlaps(rect, r)));

      placed.push(rect);
      const latLng = this.map.unproject(offset);

      const imgEl = document.createElement('img');
      imgEl.src = p.thumb;
      imgEl.width = w;
      imgEl.height = h;
      imgEl.loading = 'lazy';
      imgEl.decoding = 'async';
      imgEl.style.cursor = 'pointer';
      imgEl.dataset.fullSrc = p.url;
      imgEl.dataset.thumb = p.thumb;
      imgEl.dataset.watermark = p.watermark || 'white';
      imgEl.dataset.photoId = p.id;
      imgEl.addEventListener('click', (ev) => {
        ev.stopPropagation();
        this.currentImageUrl = imgEl.dataset.fullSrc;
        this.currentThumbUrl = imgEl.dataset.thumb;
        this.currentWatermark = imgEl.dataset.watermark;
        this.currentPhotoId  = imgEl.dataset.photoId;
        this.openDownloadModal();
      });

      const popup = L.popup({
        autoClose: false,
        closeOnClick: false,
        closeButton: false,
        autoPan: false,
        className: 'photo-popup',
        minWidth: w,
        maxWidth: w
      })
        .setLatLng(latLng)
        .setContent(imgEl)
        .addTo(this.map);

      this.openPopups.push(popup);
    });
  }

  closePopups() {
    this.openPopups.forEach(p => this.map.removeLayer(p));
    this.openPopups = [];
  }

  // ===== Modal Logic (download / watermark / crop) =====

  openDownloadModal() {
    if (!this.downloadModal) return;

    this.downloadThumb.src = this.currentThumbUrl;
    this.downloadThumb.srcset = `${this.currentThumbUrl} 300w, ${this.currentImageUrl} 1200w`;

    if (this.cropSelect) {
      this.cropSelect.value = 'original';
      this.cropContainer.classList.add('d-none');
      this.downloadThumb.classList.remove('d-none');
    }

    const url = this.currentImageUrl;
    if (this.shareEmail)    this.shareEmail.href    = `mailto:?subject=Check this photo&body=${encodeURIComponent(url)}`;
    if (this.shareFacebook) this.shareFacebook.href = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
    if (this.shareInstagram)this.shareInstagram.href= `https://www.instagram.com/?url=${encodeURIComponent(url)}`;
    if (this.shareTwitter)  this.shareTwitter.href  = `https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}`;

    if (window.bootstrap) {
      window.bootstrap.Modal.getOrCreateInstance(this.downloadModal).show();
    } else {
      this.downloadModal.style.display = 'block';
    }
  }

  onSizeButtonClick(e) {
    e.preventDefault();
    e.stopPropagation();
    const size = e.currentTarget.dataset.size;
    if (size === 'original') {
      this.downloadResized(this.currentImageUrl, undefined, 'original');
    } else {
      this.downloadResized(this.currentImageUrl, parseInt(size, 10), size);
    }
  }

  onCropSelectChange() {
    if (this.cropSelect.value === 'smartphone') {
      this.cropContainer.classList.remove('d-none');
      this.downloadThumb.classList.add('d-none');
      this.initCropper();
    } else {
      this.cropContainer.classList.add('d-none');
      this.downloadThumb.classList.remove('d-none');
    }
  }

  onMobileDownloadClick(e) {
    e.preventDefault();
    e.stopPropagation();
    const choice = this.cropSelect.value;
    if (choice === 'original') {
      this.downloadResized(this.currentImageUrl, undefined, 'mobile');
    } else {
      const container = this.cropContainer.getBoundingClientRect();
      const scaleFactor = this.cropImage.naturalWidth / this.cropImage.offsetWidth;
      const sx = -this.cropX * scaleFactor;
      const sy = -this.cropY * scaleFactor;
      const sw = container.width * scaleFactor;
      const sh = container.height * scaleFactor;
      this.cropAndDownload(this.currentImageUrl, 1080, 1920, sx, sy, sw, sh, 'mobile');
    }
  }

  initCropper() {
    this.cropX = 0;
    this.cropY = 0;
    const img = new Image();
    img.onload = () => {
      this.cropImage.src = img.src;
      const container = this.cropContainer.getBoundingClientRect();
      const scale = Math.max(container.width / img.width, container.height / img.height);
      const displayW = img.width * scale;
      const displayH = img.height * scale;
      this.cropImage.style.width = `${displayW}px`;
      this.cropImage.style.height = `${displayH}px`;
      this.cropX = (container.width - displayW) / 2;
      this.cropY = (container.height - displayH) / 2;
      this.setCropPosition();
    };
    this.cropImage.srcset = `${this.currentThumbUrl} 300w, ${this.currentImageUrl} 1200w`;
    this.cropImage.src = this.currentImageUrl;
    this.cropImage.onpointerdown = (e) => this.startDrag(e);
  }

  setCropPosition() {
    this.cropImage.style.transform = `translate(${this.cropX}px, ${this.cropY}px)`;
  }

  startDrag(e) {
    e.preventDefault();
    const startX = e.clientX;
    const startY = e.clientY;
    const imgStartX = this.cropX;
    const imgStartY = this.cropY;
    this.cropImage.setPointerCapture(e.pointerId);
    this.cropImage.onpointermove = (ev) => {
      const dx = ev.clientX - startX;
      const dy = ev.clientY - startY;
      const container = this.cropContainer.getBoundingClientRect();
      const imgW = this.cropImage.offsetWidth;
      const imgH = this.cropImage.offsetHeight;
      let newX = imgStartX + dx;
      let newY = imgStartY + dy;
      const minX = container.width - imgW;
      const minY = container.height - imgH;
      newX = Math.min(0, Math.max(minX, newX));
      newY = Math.min(0, Math.max(minY, newY));
      this.cropX = newX;
      this.cropY = newY;
      this.setCropPosition();
    };
    this.cropImage.onpointerup = this.cropImage.onpointercancel = (ev) => {
      this.cropImage.releasePointerCapture(ev.pointerId);
      this.cropImage.onpointermove = null;
      this.cropImage.onpointerup = null;
      this.cropImage.onpointercancel = null;
    };
  }

  triggerDownload(url, filename, format) {
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);

    if (this.currentPhotoId && this.registerDownloadUrlValue) {
      const endpoint = this.registerDownloadUrlValue.replace('/0/', `/${this.currentPhotoId}/`);
      fetch(endpoint, { method: 'POST', body: new URLSearchParams({ format }) }).catch(() => {});
    }
  }

  downloadResized(url, width, format = 'original') {
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
      const scale = width ? width / img.width : 1;
      const canvas = document.createElement('canvas');
      canvas.width = width ? width : img.width;
      canvas.height = img.height * scale;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      this.addWatermark(ctx, canvas.width, canvas.height, () => {
        const name = width ? `photo-${width}.jpg` : 'photo.jpg';
        this.triggerDownload(canvas.toDataURL('image/jpeg'), name, format);
      });
    };
    img.src = url;
  }

  addWatermark(ctx, canvasWidth, canvasHeight, callback) {
    const url = (this.currentWatermark === 'black')
      ? (this.watermarkBlackValue || '')
      : (this.watermarkWhiteValue || '');

    if (!url) return callback();

    const wm = new Image();
    wm.crossOrigin = 'anonymous';
    wm.onload = () => {
      const wmWidth = canvasWidth * 0.2;
      const wmHeight = wm.height * (wmWidth / wm.width);
      ctx.drawImage(wm, canvasWidth - wmWidth - 10, canvasHeight - wmHeight - 10, wmWidth, wmHeight);
      callback();
    };
    wm.src = url;
  }

  cropAndDownload(url, targetW, targetH, sx, sy, sw, sh, format = 'mobile') {
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
      const canvas = document.createElement('canvas');
      canvas.width = targetW;
      canvas.height = targetH;
      const ctx = canvas.getContext('2d');

      if (sx === undefined) {
        const aspect = targetW / targetH;
        let sWidth = img.width;
        let sHeight = img.width / aspect;
        if (sHeight > img.height) {
          sHeight = img.height;
          sWidth = sHeight * aspect;
        }
        const sX = (img.width - sWidth) / 2;
        const sY = (img.height - sHeight) / 2;
        ctx.drawImage(img, sX, sY, sWidth, sHeight, 0, 0, targetW, targetH);
      } else {
        ctx.drawImage(img, sx, sy, sw, sh, 0, 0, targetW, targetH);
      }

      this.addWatermark(ctx, targetW, targetH, () => {
        this.triggerDownload(canvas.toDataURL('image/jpeg'), `photo-${targetW}x${targetH}.jpg`, format);
      });
    };
    img.src = url;
  }
}

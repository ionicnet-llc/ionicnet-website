/*!
 * IonLightbox v1.1 - accessible, dependency-free lightbox (images + video)
 * IonicNet LLC
 * 1.2 (ionicnetllc): tall images (height > 1.3 x width, e.g. full-page screenshots) show at readable width and the stage scrolls.
 * File: /inc/ion-lightbox/ion-lightbox.js (joined into production.js by inc/js-bundle)
 *
 * Automatic (Classic Editor):
 *   Any link to an image file that wraps an image opens in the lightbox: images inserted with
 *   "Link To: Media File" and [gallery] images. The images of one gallery open as one set.
 *   class="no-lightbox" on the link or a wrapper (or data-lightbox="off") leaves it alone.
 *
 * By hand:
 *   <a href="large.jpg" data-lightbox="group-name" data-caption="Optional caption"><img src="thumb.jpg" alt="Description"></a>
 *   data-lightbox   Group name (links sharing a name become a gallery). Empty = single item.
 *   data-caption    Caption text (falls back to the image or gallery caption).
 *   data-alt        Alt text for the large image (falls back to the thumbnail's alt).
 *   data-type       Force a type: image | youtube | vimeo | video
 *   data-title      Accessible title for video iframes.
 *   data-track      URL of a WebVTT captions file (self-hosted video only).
 *   data-track-lang Language of the captions file (default "en").
 *
 * Options come from window.IonLightboxConfig (the ionic_lightbox_config filter in ion-lightbox.php).
 * After adding content with script: IonLightbox.refresh().
 *
 * 1.1: binds Classic Editor images and galleries (no block classes); Classic caption markup; no-lightbox opt-out; labels merge.
 */
(function () {
	'use strict';

	if (typeof HTMLDialogElement !== 'function') return; // Very old browser: links just open the file.

	const user = window.IonLightboxConfig || {};
	const cfg = Object.assign({ loop: true, autoplay: false }, user);
	cfg.loop = !!cfg.loop && cfg.loop !== '0';
	cfg.autoplay = !!cfg.autoplay && cfg.autoplay !== '0';

	const L = Object.assign({
		dialog: 'Media viewer',
		close: 'Close',
		prev: 'Previous',
		next: 'Next',
		image: 'Image',
		video: 'Video',
		error: 'This item could not be loaded.',
		openOriginal: 'Open it in a new tab'
	}, user.labels || {});

	const IMG_RE = /\.(jpe?g|png|gif|webp|avif|svg)(\?.*)?$/i;
	const VID_RE = /\.(mp4|webm|ogv|ogg)(\?.*)?$/i;
	const OFF = '.no-lightbox, [data-lightbox="off"]';

	const icons = {
		close: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" fill="none"/></svg>',
		prev: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>',
		next: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>'
	};

	let dialog, stage, caption, counter, live, btnClose, btnPrev, btnNext;
	let media = null;
	let items = [];
	let index = 0;
	let trigger = null;

	function esc(s) {
		return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	}

	/* ---------- Setup ---------- */

	function build() {
		dialog = document.createElement('dialog');
		dialog.className = 'ion-lb';
		dialog.setAttribute('aria-label', L.dialog);
		dialog.innerHTML =
			'<div class="ion-lb__bar">' +
				'<p class="ion-lb__counter" aria-hidden="true"></p>' +
				'<button type="button" class="ion-lb__btn ion-lb__close" aria-label="' + esc(L.close) + '">' + icons.close + '</button>' +
			'</div>' +
			'<figure class="ion-lb__stage"><figcaption class="ion-lb__caption" hidden></figcaption></figure>' +
			'<button type="button" class="ion-lb__btn ion-lb__prev" aria-label="' + esc(L.prev) + '">' + icons.prev + '</button>' +
			'<button type="button" class="ion-lb__btn ion-lb__next" aria-label="' + esc(L.next) + '">' + icons.next + '</button>' +
			'<div class="ion-lb__sr" aria-live="polite" aria-atomic="true"></div>';

		stage = dialog.querySelector('.ion-lb__stage');
		caption = dialog.querySelector('.ion-lb__caption');
		counter = dialog.querySelector('.ion-lb__counter');
		live = dialog.querySelector('.ion-lb__sr');
		btnClose = dialog.querySelector('.ion-lb__close');
		btnPrev = dialog.querySelector('.ion-lb__prev');
		btnNext = dialog.querySelector('.ion-lb__next');

		btnClose.addEventListener('click', close);
		btnPrev.addEventListener('click', () => go(-1));
		btnNext.addEventListener('click', () => go(1));

		// Esc is handled natively by <dialog>; "close" fires for every way of closing.
		dialog.addEventListener('close', cleanup);

		// Click on the dark area (not the media or controls) closes.
		dialog.addEventListener('click', (e) => {
			if (e.target === dialog || e.target === stage) close();
		});

		dialog.addEventListener('keydown', (e) => {
			if (items.length < 2) return;
			const tag = e.target.tagName;
			if (tag === 'VIDEO' || tag === 'INPUT') return; // let the video use arrow keys for seeking
			if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
			if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
		});

		// Touch swipe for images.
		let startX = 0, startY = 0;
		stage.addEventListener('touchstart', (e) => {
			startX = e.changedTouches[0].clientX;
			startY = e.changedTouches[0].clientY;
		}, { passive: true });
		stage.addEventListener('touchend', (e) => {
			if (items.length < 2 || !media || media.tagName !== 'IMG') return;
			const dx = e.changedTouches[0].clientX - startX;
			const dy = e.changedTouches[0].clientY - startY;
			if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? 1 : -1);
		}, { passive: true });

		document.body.appendChild(dialog);
	}

	/**
	 * Mark links to image files that wrap an image: Classic Editor images linked to the media file and [gallery] items.
	 * Images in the same .gallery share a group; other images open on their own.
	 */
	function autoBind() {
		const galleries = Array.from(document.querySelectorAll('.gallery'));
		document.querySelectorAll('a[href]').forEach((a) => {
			if (a.hasAttribute('data-lightbox') || a.closest(OFF)) return;
			if (!IMG_RE.test(a.getAttribute('href')) || !a.querySelector('img')) return;
			const gallery = a.closest('.gallery');
			a.setAttribute('data-lightbox', gallery ? 'ion-gallery-' + galleries.indexOf(gallery) : '');
		});
		document.querySelectorAll('[data-lightbox]').forEach((a) => {
			if (!a.closest(OFF)) a.setAttribute('aria-haspopup', 'dialog');
		});
	}

	/* ---------- Item parsing ---------- */

	function detectType(a) {
		if (a.dataset.type) return a.dataset.type;
		const href = a.getAttribute('href') || '';
		if (/youtube\.com|youtu\.be|youtube-nocookie\.com/i.test(href)) return 'youtube';
		if (/vimeo\.com/i.test(href)) return 'vimeo';
		if (VID_RE.test(href)) return 'video';
		return 'image';
	}

	/** Caption from data-caption, or the Classic [caption] / [gallery] caption around the link. */
	function captionFor(a) {
		if (a.dataset.caption) return a.dataset.caption;
		const box = a.closest('.gallery-item, .wp-caption, figure');
		const cap = box ? box.querySelector('.gallery-caption, .wp-caption-text, figcaption') : null;
		return cap ? cap.textContent.trim() : '';
	}

	function toItem(a) {
		const img = a.querySelector('img');
		const cap = captionFor(a);
		return {
			href: a.getAttribute('href'),
			type: detectType(a),
			alt: a.dataset.alt !== undefined ? a.dataset.alt : (img ? img.alt : ''),
			caption: cap,
			title: a.dataset.title || cap || (img ? img.alt : '') || L.video,
			track: a.dataset.track || '',
			trackLang: a.dataset.trackLang || 'en'
		};
	}

	function getGroup(a) {
		const name = a.getAttribute('data-lightbox');
		if (!name) return [a];
		return Array.from(document.querySelectorAll('[data-lightbox]')).filter((el) => el.getAttribute('data-lightbox') === name && !el.closest(OFF));
	}

	function youtubeId(href) {
		try {
			const u = new URL(href, location.href);
			if (u.hostname.includes('youtu.be')) return u.pathname.slice(1).split('/')[0];
			if (u.searchParams.get('v')) return u.searchParams.get('v');
			const m = u.pathname.match(/\/(embed|shorts|live)\/([^/?#]+)/);
			return m ? m[2] : '';
		} catch (err) { return ''; }
	}

	function vimeoId(href) {
		const m = String(href).match(/vimeo\.com\/(?:video\/)?(\d+)/);
		return m ? m[1] : '';
	}

	/* ---------- Rendering ---------- */

	function statusEl(text, item) {
		const p = document.createElement('p');
		p.className = 'ion-lb__media ion-lb__status';
		p.textContent = text + ' ';
		if (item) {
			const link = document.createElement('a');
			link.href = item.href;
			link.target = '_blank';
			link.rel = 'noopener';
			link.textContent = L.openOriginal;
			p.appendChild(link);
		}
		return p;
	}

	function frameEl(src, item) {
		const wrap = document.createElement('div');
		wrap.className = 'ion-lb__media ion-lb__frame';
		const iframe = document.createElement('iframe');
		iframe.src = src;
		iframe.title = item.title;
		iframe.allow = 'fullscreen; picture-in-picture; encrypted-media' + (cfg.autoplay ? '; autoplay' : '');
		iframe.allowFullscreen = true;
		wrap.appendChild(iframe);
		return wrap;
	}

	function makeMedia(item) {
		const ap = cfg.autoplay ? '&autoplay=1' : '';

		if (item.type === 'youtube') {
			const id = youtubeId(item.href);
			return id ? frameEl('https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?rel=0' + ap, item) : statusEl(L.error, item);
		}

		if (item.type === 'vimeo') {
			const id = vimeoId(item.href);
			return id ? frameEl('https://player.vimeo.com/video/' + id + '?dnt=1' + ap, item) : statusEl(L.error, item);
		}

		if (item.type === 'video') {
			const v = document.createElement('video');
			v.className = 'ion-lb__media ion-lb__video';
			v.controls = true;
			v.preload = 'metadata';
			v.playsInline = true;
			if (cfg.autoplay) v.autoplay = true;
			v.src = item.href;
			if (item.track) {
				const t = document.createElement('track');
				t.kind = 'captions';
				t.src = item.track;
				t.srclang = item.trackLang;
				t.label = 'Captions';
				t.default = true;
				v.appendChild(t);
			}
			v.addEventListener('error', () => { if (media === v) swap(statusEl(L.error, item)); });
			return v;
		}

		// Image
		const img = document.createElement('img');
		img.className = 'ion-lb__media ion-lb__img';
		img.alt = item.alt;
		img.decoding = 'async';
		img.addEventListener('error', () => { if (media === img) swap(statusEl(L.error, item)); });
		// Tall images (full-page screenshots): show at readable width and let the stage scroll.
		img.addEventListener('load', () => {
			if (media !== img) return;
			const tall = img.naturalHeight > img.naturalWidth * 1.3;
			stage.classList.toggle('is-tall', tall);
			if (tall) { stage.tabIndex = 0; stage.setAttribute('aria-label', L.scroll || 'Scroll to see the whole image'); stage.scrollTop = 0; }
		});
		img.src = item.href;
		return img;
	}

	function swap(el) {
		if (media) {
			if (media.tagName === 'VIDEO') media.pause();
			media.remove();
		}
		media = el;
		stage.classList.remove('is-tall');
		stage.removeAttribute('tabindex');
		stage.removeAttribute('aria-label');
		if (el) stage.insertBefore(el, caption);
	}

	function render(i, announce) {
		const n = items.length;
		index = cfg.loop ? (i + n) % n : Math.max(0, Math.min(i, n - 1));
		const item = items[index];

		swap(makeMedia(item));

		caption.textContent = item.caption;
		caption.hidden = !item.caption;

		const multi = n > 1;
		counter.textContent = multi ? (index + 1) + ' / ' + n : '';
		btnPrev.hidden = !multi;
		btnNext.hidden = !multi;

		if (multi && !cfg.loop) {
			const active = document.activeElement;
			btnPrev.disabled = index === 0;
			btnNext.disabled = index === n - 1;
			if (active === btnPrev && btnPrev.disabled) btnNext.focus();
			if (active === btnNext && btnNext.disabled) btnPrev.focus();
		}

		if (announce && multi) {
			const kind = item.type === 'image' ? L.image : L.video;
			live.textContent = kind + ' ' + (index + 1) + ' of ' + n + (item.caption ? ': ' + item.caption : '');
		}

		preload();
	}

	function preload() {
		if (items.length < 2) return;
		[index + 1, index - 1].forEach((i) => {
			const it = items[(i + items.length) % items.length];
			if (it && it.type === 'image') { const p = new Image(); p.src = it.href; }
		});
	}

	/* ---------- Open / navigate / close ---------- */

	function open(a) {
		if (!dialog) build();
		const group = getGroup(a);
		items = group.map(toItem);
		trigger = a;
		render(Math.max(0, group.indexOf(a)), false);
		document.documentElement.classList.add('ion-lb-open');
		dialog.showModal();
		btnClose.focus();
	}

	function go(step) {
		render(index + step, true);
	}

	function close() {
		if (dialog && dialog.open) dialog.close();
	}

	function cleanup() {
		swap(null); // removes the iframe/video, which stops playback
		live.textContent = '';
		document.documentElement.classList.remove('ion-lb-open');
		if (trigger && document.contains(trigger)) trigger.focus();
		trigger = null;
	}

	/* ---------- Wire up ---------- */

	document.addEventListener('click', (e) => {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return; // Ctrl/Cmd-click still opens a new tab
		const a = e.target.closest('[data-lightbox]');
		if (!a || !a.getAttribute('href') || a.closest(OFF)) return;
		e.preventDefault();
		open(a);
	});

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', autoBind);
	else autoBind();

	window.IonLightbox = { open: open, close: close, refresh: autoBind };
})();

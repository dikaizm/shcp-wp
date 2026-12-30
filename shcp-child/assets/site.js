// Spec tabs, mobile menu, contact form success/fail panels.
document.addEventListener('click', function (e) {
	var tab = e.target.closest('.shcp-spec-tabs button');
	if (tab && !tab.disabled) {
		var tabs = [].slice.call(tab.parentNode.children);
		var panels = tab.closest('.shcp-spec').querySelectorAll('.shcp-spec-panel');
		tabs.forEach(function (b, i) {
			b.setAttribute('aria-selected', b === tab);
			panels[i].hidden = b !== tab;
		});
	}

	var burger = e.target.closest('.shcp-burger');
	if (burger) {
		var open = burger.closest('.shcp-header').classList.toggle('is-open');
		burger.setAttribute('aria-expanded', open);
	}

	var back = e.target.closest('.shcp-form-card [data-back]');
	if (back) {
		showState(back.closest('.shcp-form-card'), null);
	}
});

function showState(card, state) {
	card.querySelector('.wpcf7').hidden = !!state;
	card.querySelectorAll('.shcp-form-state').forEach(function (el) {
		el.hidden = el.dataset.state !== state;
	});
	card.scrollIntoView({ block: 'center' });
}

document.addEventListener('wpcf7mailsent', function (e) {
	var card = e.target.closest('.shcp-form-card');
	if (!card) return;
	var msg = card.querySelector('[data-state="ok"] .shcp-form-state__msg');
	var name = e.target.querySelector('[name="full-name"]').value;
	var email = e.target.querySelector('[name="your-email"]').value;
	msg.textContent = msg.dataset.template.replace('[full-name]', name.split(' ')[0]).replace('[your-email]', email);
	showState(card, 'ok');
});

document.addEventListener('wpcf7mailfailed', function (e) {
	var card = e.target.closest('.shcp-form-card');
	if (card) showState(card, 'fail');
});

// Lock page scroll while the full-screen mobile menu is open; close it after choosing a link.
document.addEventListener('click', function (e) {
	var header = document.querySelector('.shcp-header');
	if (!header) return;
	if (e.target.closest('.shcp-header.is-open .shcp-nav a')) {
		header.classList.remove('is-open');
	}
	document.body.classList.toggle('shcp-menu-open', header.classList.contains('is-open'));
});

// Scroll reveal: tag each block with the direction its layout calls for, add .is-in when it scrolls into view
// (styles in style.css). Side by side -> each column from its own side; text hugging one side -> from that side;
// everything else (centred, full width, grids, tables, forms, and all of tablet/mobile) rises.
(function () {
	var root = document.documentElement;
	if (!root.classList.contains('shcp-js')) return;
	var desktop = window.matchMedia('(min-width: 1025px)').matches;
	var targets = [];

	function kids(el) {
		return Array.prototype.reduce.call(el.children, function (list, c) {
			// display:contents has no box to animate: take its children (About vision column on tablet).
			return list.concat(getComputedStyle(c).display === 'contents' ? kids(c) : c);
		}, []);
	}
	function inner(el) { return el.querySelector(':scope > .e-con-inner') || el; }
	function isPair(el, items) { return desktop && items.length === 2 && getComputedStyle(el).flexDirection === 'row'; }
	function sideOf(el) {
		if (!desktop) return 'up';
		var prev = el.previousElementSibling, next = el.nextElementSibling;
		if (el.closest('#alkyd') || el.querySelector('.shcp-motto') || (next && next.classList.contains('shcp-solutions-img'))) return 'right';
		if (el.closest('#upr, #trading') || (prev && prev.classList.contains('elementor-widget-shcp-list-products'))) return 'left';
		return 'up';
	}
	function tag(el, direction, k) {
		el.dataset.anim = direction;
		el.style.setProperty('--reveal-delay', Math.min(k, 3) * 0.15 + 's');
		targets.push(el);
	}
	function add(box, items) {
		var pair = isPair(box, items);
		items.forEach(function (el, k) {
			var column = inner(el), parts = el.classList.contains('e-con') ? kids(column) : [];
			// A block that is itself two columns (About plants), or the Home product cards + card: animate its parts.
			if (!pair && (isPair(column, parts) || parts.some(function (p) { return p.classList.contains('elementor-widget-shcp-list-products'); }))) {
				add(column, parts);
			} else {
				tag(el, pair ? (k ? 'right' : 'left') : sideOf(el), k);
			}
		});
	}
	document.querySelectorAll(':is([data-elementor-type="wp-page"], [data-elementor-type="single-post"]) > .e-con:not(:first-child)').forEach(function (section) {
		add(inner(section), kids(inner(section)));
	});
	// Application cards reveal one by one: their list is far taller than the screen.
	document.querySelectorAll('.shcp-group .e-loop-item').forEach(function (card) { tag(card, 'up', 0); });

	if (!('IntersectionObserver' in window)) {
		targets.forEach(function (el) { el.classList.add('is-in'); });
	} else {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (!e.isIntersecting) return;
				var el = e.target;
				// Cards: stagger left to right by their column, the same on every row and screen width.
				if (el.classList.contains('e-loop-item')) {
					var column = Math.round((el.getBoundingClientRect().left - el.parentElement.getBoundingClientRect().left) / el.offsetWidth);
					el.style.setProperty('--reveal-delay', column * 0.12 + 's');
				}
				el.classList.add('is-in');
				io.unobserve(el);
			});
		}, { rootMargin: '0px 0px -8% 0px' });
		targets.forEach(function (el) { io.observe(el); });
	}
	root.classList.add('shcp-ready');
})();

// Applications: UPR / Alkyd groups collapse on the bar; links/hash to a group open it first.
(function () {
	function toggle(group, open) {
		var bar = group.querySelector('.shcp-group-bar');
		group.classList.toggle('is-collapsed', !open);
		if (bar) bar.setAttribute('aria-expanded', open ? 'true' : 'false');
	}
	document.querySelectorAll('.shcp-group').forEach(function (g) {
		var bar = g.querySelector('.shcp-group-bar');
		if (!bar) return;
		bar.addEventListener('click', function () { toggle(g, g.classList.contains('is-collapsed')); });
		bar.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(g, g.classList.contains('is-collapsed')); }
		});
	});
	var moved = false;
	['wheel', 'touchstart', 'keydown'].forEach(function (ev) { window.addEventListener(ev, function () { moved = true; }, { passive: true, once: true }); });
	function openHash() {
		var g = location.hash && document.querySelector('.shcp-group' + location.hash);
		if (g) { toggle(g, true); g.scrollIntoView(); }
	}
	openHash();
	// Images and fonts shift the layout after the first scroll: land on the group again once the page has settled, unless the visitor already scrolled.
	function settle() { if (!moved) openHash(); }
	window.addEventListener('load', function () { settle(); setTimeout(settle, 400); });
	window.addEventListener('hashchange', function () { moved = false; openHash(); });
})();

/* Milestones scroll to the screen edge: --bleed = distance from the viewport edge to the content edge. */
(function () {
	var row = document.querySelector('.shcp-milestones');
	if (!row) return;
	function bleed() {
		row.style.setProperty('--bleed', '0px');
		row.style.setProperty('--bleed-r', '0px');
		var r = row.getBoundingClientRect(); // bleed is 0 here, so this is the content edge
		row.style.setProperty('--bleed', r.left + 'px');
		row.style.setProperty('--bleed-r', Math.max(0, document.documentElement.clientWidth - r.right) + 'px');
	}
	// Previous / next arrows, one milestone per click; hidden when everything fits.
	var nav = document.createElement('div');
	nav.className = 'shcp-milestones-nav';
	var id = document.documentElement.lang.indexOf('id') === 0;
	var arrows = [[-1, id ? 'Sebelumnya' : 'Previous'], [1, id ? 'Berikutnya' : 'Next']].map(function (a) {
		var button = nav.appendChild(document.createElement('button'));
		button.type = 'button';
		button.setAttribute('aria-label', a[1]);
		button.addEventListener('click', function () {
			var items = row.children;
			row.scrollBy({ left: a[0] * (items.length > 1 ? items[1].offsetLeft - items[0].offsetLeft : row.clientWidth) });
		});
		return button;
	});
	row.after(nav);
	function state() {
		var max = row.scrollWidth - row.clientWidth;
		nav.hidden = max <= 1;
		arrows[0].disabled = row.scrollLeft <= 1;
		arrows[1].disabled = row.scrollLeft >= max - 1;
	}
	function update() {
		bleed();
		// The nav runs to the screen's right edge but starts at the content edge: trim it so the arrows sit at the screen's centre.
		nav.style.marginRight = '0px';
		var r = nav.getBoundingClientRect();
		nav.style.marginRight = Math.max(0, r.left - (document.documentElement.clientWidth - r.right)) + 'px';
		state();
	}

	update();
	row.addEventListener('scroll', state, { passive: true });
	window.addEventListener('resize', update);
	window.addEventListener('load', update);
})();

/* Homepage hero slider. In the Elementor editor the slides are listed one under another instead (style.css). */
(function () {
	if (document.body.classList.contains('elementor-editor-active') || !window.Swiper) return;
	document.querySelectorAll('.shcp-slider').forEach(function (el) {
		var dots = el.querySelector('.swiper-pagination');
		var delay = parseInt(el.getAttribute('data-autoplay'), 10) || 0; // set in the Elementor widget
		if (!dots) return; // single slide
		new window.Swiper(el, { loop: true, speed: 600, autoplay: delay ? { delay: delay, disableOnInteraction: false } : false, pagination: { el: dots, clickable: true } });
	});
})();

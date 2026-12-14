(function () {
	'use strict';
	Array.prototype.forEach.call(document.querySelectorAll('[data-apr-rel]'), function (raiz) {
		var pista = raiz.querySelector('[data-rel-pista]');
		var prev = raiz.querySelector('[data-rel-prev]');
		var next = raiz.querySelector('[data-rel-next]');
		var puntosEl = raiz.querySelector('[data-rel-puntos]');
		var slides = Array.prototype.slice.call(pista.children);
		var puntos = [];
		var ticking = false;

		slides.forEach(function (s, i) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'apr__punto';
			b.setAttribute('aria-label', 'Ir al producto ' + (i + 1));
			b.addEventListener('click', function () { irA(i); });
			puntosEl.appendChild(b);
			puntos.push(b);
		});

		function paso() {
			var s = slides[0];
			return s ? s.getBoundingClientRect().width + (parseFloat(getComputedStyle(pista).columnGap) || 0) : 0;
		}

		function irA(i) {
			pista.scrollTo({ left: slides[i].offsetLeft - pista.offsetLeft, behavior: 'smooth' });
		}

		function actualizar() {
			ticking = false;
			var max = pista.scrollWidth - pista.clientWidth;
			var x = pista.scrollLeft;
			var hay = max > 4;
			prev.hidden = !hay || x <= 4;
			next.hidden = !hay || x >= max - 4;
			puntosEl.style.visibility = hay ? '' : 'hidden';
			var p = paso();
			var activo = p ? Math.min(slides.length - 1, Math.round(x / p)) : 0;
			if (x >= max - 4 && hay) { activo = slides.length - 1; }
			puntos.forEach(function (d, i) {
				d.classList.toggle('is-activo', i === activo);
				if (i === activo) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
			});
		}

		function pedir() {
			if (!ticking) { ticking = true; requestAnimationFrame(actualizar); }
		}

		prev.addEventListener('click', function () { pista.scrollBy({ left: -paso() * 1, behavior: 'smooth' }); });
		next.addEventListener('click', function () { pista.scrollBy({ left: paso() * 1, behavior: 'smooth' }); });
		pista.addEventListener('scroll', pedir, { passive: true });
		window.addEventListener('resize', pedir);
		window.addEventListener('load', pedir);
		actualizar();
	});
})();

(function () {
	'use strict';
	var reducido = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	Array.prototype.forEach.call(document.querySelectorAll('[data-aa-mc]'), function (raiz) {
		var pista = raiz.querySelector('[data-mc-pista]');
		var prev = raiz.querySelector('[data-mc-prev]');
		var next = raiz.querySelector('[data-mc-next]');
		var puntosEl = raiz.querySelector('[data-mc-puntos]');
		var slides = Array.prototype.slice.call(pista.children);
		var puntos = [];
		var pausa = false;
		var visible = true;
		var reanudar = null;
		var ticking = false;

		function paso() {
			var s = slides[0];
			return s ? s.getBoundingClientRect().width + (parseFloat(getComputedStyle(pista).columnGap) || 0) : 0;
		}
		function max() { return pista.scrollWidth - pista.clientWidth; }
		function paginas() { return Math.max(1, Math.ceil(pista.scrollWidth / Math.max(1, pista.clientWidth))); }

		function construirPuntos() {
			puntosEl.innerHTML = '';
			puntos = [];
			var n = paginas();
			for (var i = 0; i < n; i++) {
				(function (k) {
					var b = document.createElement('button');
					b.type = 'button';
					b.className = 'aa-mc__punto';
					b.setAttribute('aria-label', 'Ir a la página ' + (k + 1));
					b.addEventListener('click', function () {
						pausar(8000);
						pista.scrollTo({ left: n > 1 ? max() * k / (n - 1) : 0, behavior: 'smooth' });
					});
					puntosEl.appendChild(b);
					puntos.push(b);
				})(i);
			}
		}

		function actualizar() {
			ticking = false;
			var m = max(), x = pista.scrollLeft, hay = m > 4;
			prev.hidden = !hay || x <= 4;
			next.hidden = !hay || x >= m - 4;
			puntosEl.style.visibility = hay ? '' : 'hidden';
			var n = puntos.length;
			var act = hay && n > 1 ? Math.round(x / m * (n - 1)) : 0;
			puntos.forEach(function (d, i) { d.classList.toggle('is-activo', i === act); });
		}
		function pedir() { if (!ticking) { ticking = true; requestAnimationFrame(actualizar); } }

		function avanzar() {
			var m = max();
			if (m <= 4) { return; }
			if (pista.scrollLeft >= m - 4) { pista.scrollTo({ left: 0, behavior: 'smooth' }); }
			else { pista.scrollBy({ left: paso(), behavior: 'smooth' }); }
		}

		function pausar(ms) {
			pausa = true;
			clearTimeout(reanudar);
			if (ms) { reanudar = setTimeout(function () { pausa = false; }, ms); }
		}

		prev.addEventListener('click', function () { pausar(8000); pista.scrollBy({ left: -paso(), behavior: 'smooth' }); });
		next.addEventListener('click', function () { pausar(8000); pista.scrollBy({ left: paso(), behavior: 'smooth' }); });
		pista.addEventListener('scroll', pedir, { passive: true });
		raiz.addEventListener('mouseenter', function () { pausar(0); });
		raiz.addEventListener('mouseleave', function () { pausa = false; });
		raiz.addEventListener('focusin', function () { pausar(0); });
		raiz.addEventListener('focusout', function () { pausa = false; });
		pista.addEventListener('touchstart', function () { pausar(8000); }, { passive: true });
		window.addEventListener('resize', function () { construirPuntos(); pedir(); });

		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (e) { visible = e[0].isIntersecting; }).observe(raiz);
		}

		construirPuntos();
		actualizar();

		// Autoplay: se detiene al pasar el mouse, al enfocar, al tocar, con la pestaña oculta o fuera de pantalla.
		if (!reducido) {
			setInterval(function () {
				if (!pausa && visible && !document.hidden) { avanzar(); }
			}, 3500);
		}
	});
})();

(function () {
	'use strict';
	var reducido = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var VELOCIDAD = 40; // pixeles por segundo

	Array.prototype.forEach.call(document.querySelectorAll('[data-aa-mc]'), function (raiz) {
		var cinta = raiz.querySelector('[data-mc-cinta]');
		var filas = Array.prototype.slice.call(raiz.querySelectorAll('[data-mc-fila]'));
		if (!filas.length) { return; }

		var originales = filas.map(function (f) { return Array.prototype.slice.call(f.children); });
		var x = 0, ciclos = [];
		var pausa = false, arrastrando = false, fueraDePantalla = false;
		var ultimo = 0, inicioX = 0, inicioPos = 0, movido = false;

		// Cada fila repite sus marcas hasta cubrir dos veces el ancho visible; su ciclo es el ancho de un juego completo.
		function construir() {
			var vista = raiz.clientWidth || 800;
			var gap = parseFloat(getComputedStyle(filas[0]).columnGap) || 0;
			ciclos = [];
			filas.forEach(function (fila, i) {
				while (fila.children.length > originales[i].length) { fila.removeChild(fila.lastChild); }
				var un = 0;
				originales[i].forEach(function (li) { un += li.getBoundingClientRect().width + gap; });
				var veces = Math.max(1, Math.ceil((vista * 2) / Math.max(1, un)));
				for (var k = 0; k < veces; k++) {
					originales[i].forEach(function (li) {
						var c = li.cloneNode(true);
						c.setAttribute('aria-hidden', 'true');
						Array.prototype.forEach.call(c.querySelectorAll('a'), function (a) { a.tabIndex = -1; });
						fila.appendChild(c);
					});
				}
				ciclos.push(un);
			});
		}

		function aplicar() {
			filas.forEach(function (fila, i) {
				var c = ciclos[i] || 0;
				var d = c > 0 ? ((x % c) + c) % c : 0;
				// La segunda fila arranca desfasada media marca para que no queden alineadas.
				fila.style.transform = 'translate3d(' + (-(d + (i % 2 ? c / (originales[i].length * 2 || 2) : 0))) + 'px,0,0)';
			});
		}

		function paso(t) {
			if (!ultimo) { ultimo = t; }
			var dt = Math.min(0.05, (t - ultimo) / 1000);
			ultimo = t;
			if (!reducido && !pausa && !arrastrando && !fueraDePantalla && !document.hidden) {
				x += VELOCIDAD * dt;
				aplicar();
			}
			requestAnimationFrame(paso);
		}

		// Arrastre con mouse o dedo
		raiz.addEventListener('pointerdown', function (ev) {
			if (ev.pointerType === 'mouse' && ev.button !== 0) { return; }
			arrastrando = true; movido = false;
			inicioX = ev.clientX; inicioPos = x;
			raiz.classList.add('is-arrastrando');
			try { raiz.setPointerCapture(ev.pointerId); } catch (e) {}
		});
		raiz.addEventListener('pointermove', function (ev) {
			if (!arrastrando) { return; }
			var dx = ev.clientX - inicioX;
			if (Math.abs(dx) > 5) { movido = true; }
			x = inicioPos - dx;
			aplicar();
		});
		function soltar(ev) {
			if (!arrastrando) { return; }
			arrastrando = false;
			raiz.classList.remove('is-arrastrando');
			try { raiz.releasePointerCapture(ev.pointerId); } catch (e) {}
		}
		raiz.addEventListener('pointerup', soltar);
		raiz.addEventListener('pointercancel', soltar);
		// Si hubo arrastre, no se abre el enlace de la marca
		raiz.addEventListener('click', function (ev) {
			if (movido) { ev.preventDefault(); ev.stopPropagation(); movido = false; }
		}, true);
		raiz.addEventListener('dragstart', function (ev) { ev.preventDefault(); });

		raiz.addEventListener('mouseenter', function () { pausa = true; });
		raiz.addEventListener('mouseleave', function () { pausa = false; });
		raiz.addEventListener('focusin', function () { pausa = true; });
		raiz.addEventListener('focusout', function () { pausa = false; });

		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (e) { fueraDePantalla = !e[0].isIntersecting; }).observe(raiz);
		}

		var rt;
		window.addEventListener('resize', function () {
			clearTimeout(rt);
			rt = setTimeout(function () { construir(); aplicar(); }, 150);
		});

		function iniciar() { construir(); aplicar(); requestAnimationFrame(paso); }
		if (document.readyState === 'complete') { iniciar(); } else { window.addEventListener('load', iniciar); }
	});
})();

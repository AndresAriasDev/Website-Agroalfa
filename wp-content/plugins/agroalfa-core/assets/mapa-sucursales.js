(function () {
	'use strict';

	var cargaLeaflet = null;

	function cargarLeaflet(raiz) {
		if (window.L) { return Promise.resolve(); }
		if (cargaLeaflet) { return cargaLeaflet; }
		cargaLeaflet = new Promise(function (ok, error) {
			var css = document.createElement('link');
			css.rel = 'stylesheet';
			css.href = raiz.dataset.leafletCss;
			document.head.appendChild(css);
			var js = document.createElement('script');
			js.src = raiz.dataset.leafletJs;
			js.onload = ok;
			js.onerror = error;
			document.head.appendChild(js);
		});
		return cargaLeaflet;
	}

	function iniciar(raiz) {
		var datos;
		try { datos = JSON.parse(raiz.dataset.sucursales); } catch (e) { return; }
		if (!datos.length) { return; }

		cargarLeaflet(raiz).then(function () {
			var cont = raiz.querySelector('[data-agm-mapa]');
			var mapa = L.map(cont, Object.assign(AgroalfaMapa.opciones(), { attributionControl: true }));
			AgroalfaMapa.activar(mapa);
			L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 18,
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
			}).addTo(mapa);

			var marcadores = {};
			var puntos = [];
			datos.forEach(function (s) {
				var icono = L.divIcon({
					className: 'agm-pin' + (s.matriz ? ' agm-pin--matriz' : ''),
					html: '<svg viewBox="0 0 28 40" width="28" height="40" aria-hidden="true"><path d="M14 0C6.3 0 0 6.2 0 13.8 0 23.6 14 40 14 40s14-16.4 14-26.2C28 6.2 21.7 0 14 0z"/><circle cx="14" cy="14" r="5.5"/></svg>',
					iconSize: [28, 40],
					iconAnchor: [14, 40]
				});
				var m = L.marker([s.lat, s.lng], { icon: icono, title: s.nombre, keyboard: true }).addTo(mapa);
				m.on('click', function () { elegir(s.id, false); });
				marcadores[s.id] = m;
				puntos.push([s.lat, s.lng]);
			});
			mapa.fitBounds(puntos, { padding: [40, 40], maxZoom: 14 });
			raiz.classList.add('is-listo');

			var nombre = raiz.querySelector('[data-agm-nombre]');
			var dir = raiz.querySelector('[data-agm-dir]');
			var tel = raiz.querySelector('[data-agm-tel]');
			var items = raiz.querySelectorAll('.agm__item');
			var actual = datos[0].id;

			function elegir(id, mover) {
				var s = datos.filter(function (d) { return d.id === id; })[0];
				if (!s) { return; }
				actual = id;
				raiz.classList.add('is-sel');
				nombre.textContent = s.nombre;
				dir.textContent = s.direccion;
				tel.querySelector('[data-agm-telnum]').textContent = s.telefono;
				tel.href = 'tel:+505' + s.tel;
				Array.prototype.forEach.call(items, function (b) {
					var on = Number(b.dataset.id) === id;
					b.classList.toggle('is-activo', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
					if (on) {
						var li = b.parentNode;
						if (li.hidden) { mostrarTodas(); }
					}
				});
				Object.keys(marcadores).forEach(function (k) {
					var el = marcadores[k].getElement();
					if (el) { el.classList.toggle('is-activo', Number(k) === id); }
				});
				if (mover !== false) { mapa.flyTo([s.lat, s.lng], Math.max(mapa.getZoom(), 14), { duration: 0.6 }); }
			}

			var mas = raiz.querySelector('[data-agm-mas]');
			function mostrarTodas() {
				Array.prototype.forEach.call(raiz.querySelectorAll('.agm__item--oculto'), function (li) { li.hidden = false; });
				if (mas) { mas.hidden = true; mas.setAttribute('aria-expanded', 'true'); }
			}
			if (mas) { mas.addEventListener('click', mostrarTodas); }

			Array.prototype.forEach.call(items, function (b) {
				b.addEventListener('click', function () { elegir(Number(b.dataset.id)); });
			});
			if (raiz.hasAttribute('data-agm-simple')) { actual = (datos.filter(function (d) { return d.matriz; })[0] || datos[0]).id; }
			elegir(actual, false);
		}).catch(function () {
			raiz.classList.add('is-error');
		});
	}

	function arrancar() {
		var raices = document.querySelectorAll('[data-agm]');
		if (!raices.length) { return; }
		if (!('IntersectionObserver' in window)) {
			Array.prototype.forEach.call(raices, iniciar);
			return;
		}
		var obs = new IntersectionObserver(function (entradas) {
			entradas.forEach(function (e) {
				if (e.isIntersecting) { obs.unobserve(e.target); iniciar(e.target); }
			});
		}, { rootMargin: '200px 0px' });
		Array.prototype.forEach.call(raices, function (r) { obs.observe(r); });
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', arrancar); } else { arrancar(); }
})();

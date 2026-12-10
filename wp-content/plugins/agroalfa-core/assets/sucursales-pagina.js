(function () {
	'use strict';
	var carga = null;

	function cargarLeaflet(raiz) {
		if (window.L) { return Promise.resolve(); }
		if (carga) { return carga; }
		carga = new Promise(function (ok, error) {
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
		return carga;
	}

	function iniciar(raiz) {
		var datos;
		try { datos = JSON.parse(raiz.dataset.sucursales); } catch (e) { return; }
		if (!datos.length) { return; }

		cargarLeaflet(raiz).then(function () {
			var mapa = L.map(raiz.querySelector('[data-asp-mapa]'), { scrollWheelZoom: false, zoomControl: false, dragging: !L.Browser.mobile, tap: false });
			L.control.zoom({ position: 'bottomright', zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(mapa);
			L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 18,
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
			}).addTo(mapa);

			var marcadores = {};
			var puntos = [];
			datos.forEach(function (s) {
				var icono = L.divIcon({
					className: 'asp-pin' + (s.matriz ? ' asp-pin--matriz' : ''),
					html: '<svg viewBox="0 0 28 40" width="28" height="40" aria-hidden="true"><path d="M14 0C6.3 0 0 6.2 0 13.8 0 23.6 14 40 14 40s14-16.4 14-26.2C28 6.2 21.7 0 14 0z"/><circle cx="14" cy="14" r="5.5"/></svg>',
					iconSize: [28, 40],
					iconAnchor: [14, 40]
				});
				var m = L.marker([s.lat, s.lng], { icon: icono, title: s.nombre }).addTo(mapa);
				m.on('click', function () { elegir(s.id, false); });
				marcadores[s.id] = m;
				puntos.push([s.lat, s.lng]);
			});
			mapa.fitBounds(puntos, { padding: [40, 40], maxZoom: 14 });
			raiz.classList.add('is-listo');

			// Zoom con Ctrl + rueda; la rueda sola sigue haciendo scroll de la página.
			var cont = mapa.getContainer();
			var aviso = document.createElement('div');
			aviso.className = 'asp__aviso';
			aviso.textContent = 'Usa Ctrl + rueda para ampliar';
			cont.appendChild(aviso);
			var tAviso = 0, ultimo = 0;
			cont.addEventListener('wheel', function (e) {
				if (e.ctrlKey || e.metaKey) {
					e.preventDefault();
					var ahora = Date.now();
					if (ahora - ultimo < 200) { return; }
					ultimo = ahora;
					mapa.setZoomAround(mapa.mouseEventToContainerPoint(e), mapa.getZoom() + (e.deltaY < 0 ? 1 : -1));
				} else {
					aviso.classList.add('is-visible');
					clearTimeout(tAviso);
					tAviso = setTimeout(function () { aviso.classList.remove('is-visible'); }, 1200);
				}
			}, { passive: false });

			var nombre = raiz.querySelector('[data-asp-nombre]');
			var dir = raiz.querySelector('[data-asp-dir]');
			var telnum = raiz.querySelector('[data-asp-telnum]');
			var ruta = raiz.querySelector('[data-asp-ruta]');
			var llamar = raiz.querySelector('[data-asp-llamar]');
			var items = raiz.querySelectorAll('.asp__item');

			function elegir(id, mover) {
				var s = datos.filter(function (d) { return d.id === id; })[0];
				if (!s) { return; }
				nombre.textContent = s.nombre;
				dir.textContent = s.direccion;
				telnum.textContent = s.telefono;
				ruta.href = 'https://www.google.com/maps/dir/?api=1&destination=' + s.lat + ',' + s.lng;
				llamar.href = 'tel:+505' + s.tel;
				Array.prototype.forEach.call(items, function (b) {
					var on = Number(b.dataset.id) === id;
					b.classList.toggle('is-activo', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				Object.keys(marcadores).forEach(function (k) {
					var el = marcadores[k].getElement();
					if (el) { el.classList.toggle('is-activo', Number(k) === id); }
				});
				if (mover !== false) { mapa.flyTo([s.lat, s.lng], Math.max(mapa.getZoom(), 14), { duration: 0.6 }); }
			}

			Array.prototype.forEach.call(items, function (b) {
				b.addEventListener('click', function () { elegir(Number(b.dataset.id)); });
			});
			elegir(datos[0].id, false);
		}).catch(function () { raiz.classList.add('is-error'); });
	}

	function arrancar() {
		var raices = document.querySelectorAll('[data-asp]');
		if (!raices.length) { return; }
		if (!('IntersectionObserver' in window)) { Array.prototype.forEach.call(raices, iniciar); return; }
		var obs = new IntersectionObserver(function (es) {
			es.forEach(function (e) { if (e.isIntersecting) { obs.unobserve(e.target); iniciar(e.target); } });
		}, { rootMargin: '200px 0px' });
		Array.prototype.forEach.call(raices, function (r) { obs.observe(r); });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', arrancar); } else { arrancar(); }
})();

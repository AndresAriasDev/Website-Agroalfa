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

	function esIOS() {
		return /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
	}

	function iniciar(raiz) {
		var p, otras = [];
		try { p = JSON.parse(raiz.dataset.planta); } catch (e) { return; }
		try { otras = JSON.parse(raiz.dataset.otras || '[]'); } catch (e) {}

		cargarLeaflet(raiz).then(function () {
			var mapa = L.map(raiz.querySelector('[data-amp-mapa]'), Object.assign(AgroalfaMapa.opciones(), { zoomSnap: 0.25 }));
			AgroalfaMapa.activar(mapa);
			AgroalfaMapa.capaBase(mapa, raiz);

			var iconoOtra = L.divIcon({
				className: 'amp-pin amp-pin--otra',
				html: '<svg viewBox="0 0 28 40" width="28" height="40" aria-hidden="true"><path d="M14 0C6.3 0 0 6.2 0 13.8 0 23.6 14 40 14 40s14-16.4 14-26.2C28 6.2 21.7 0 14 0z"/><circle cx="14" cy="14" r="5.5"/></svg>',
				iconSize: [28, 40],
				iconAnchor: [14, 40],
				tooltipAnchor: [0, -36]
			});
			otras.forEach(function (o) {
				L.marker([o.lat, o.lng], { icon: iconoOtra, title: o.nombre, keyboard: false })
					.bindTooltip(o.nombre, { direction: 'top' }).addTo(mapa);
			});
			var icono = L.divIcon({
				className: 'amp-pin',
				html: '<svg viewBox="0 0 28 40" width="38" height="54" aria-hidden="true"><path d="M14 0C6.3 0 0 6.2 0 13.8 0 23.6 14 40 14 40s14-16.4 14-26.2C28 6.2 21.7 0 14 0z"/><circle cx="14" cy="14" r="5.5"/></svg>',
				iconSize: [38, 54],
				iconAnchor: [19, 54]
			});
			L.marker([p.lat, p.lng], { icon: icono, title: p.nombre, keyboard: false, zIndexOffset: 1000 }).addTo(mapa);

			// Nicaragua completa; en escritorio se deja libre el lado de la tarjeta.
			var escritorio = window.matchMedia('(min-width:768px)').matches;
			mapa.fitBounds([[11.0, -87.4], [14.9, -83.3]], {
				paddingTopLeft: [escritorio ? Math.min(460, raiz.clientWidth * 0.34) : 10, 10],
				paddingBottomRight: [10, 10]
			});
			raiz.classList.add('is-listo');

			var ruta = raiz.querySelector('[data-amp-ruta]');
			if (ruta && esIOS()) { ruta.href = 'https://maps.apple.com/?daddr=' + p.lat + ',' + p.lng + '&dirflg=d'; }
		}).catch(function () { raiz.classList.add('is-error'); });
	}

	function arrancar() {
		var raices = document.querySelectorAll('[data-amp]');
		if (!raices.length) { return; }
		if (!('IntersectionObserver' in window)) { Array.prototype.forEach.call(raices, iniciar); return; }
		var obs = new IntersectionObserver(function (es) {
			es.forEach(function (e) { if (e.isIntersecting) { obs.unobserve(e.target); iniciar(e.target); } });
		}, { rootMargin: '200px 0px' });
		Array.prototype.forEach.call(raices, function (r) { obs.observe(r); });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', arrancar); } else { arrancar(); }
})();

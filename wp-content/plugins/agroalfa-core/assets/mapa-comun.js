/* Comportamiento compartido de los mapas Leaflet de Agroalfa:
 * botones de zoom abajo a la derecha, Ctrl + rueda para ampliar (la rueda sola
 * hace scroll de la página, con aviso) y pellizco con dos dedos en móvil. */
(function () {
	'use strict';
	window.AgroalfaMapa = {
		opciones: function () {
			return { scrollWheelZoom: false, zoomControl: false, dragging: !L.Browser.mobile, tap: false };
		},
		// Capa base de mosaicos. La configuración llega en data-tiles (filtrable desde PHP).
		// referrerPolicy fuerza el envío del Referer (OSM bloquea peticiones sin él),
		// aunque el servidor mande Referrer-Policy: no-referrer.
		capaBase: function (mapa, raiz) {
			var cfg = {};
			try { cfg = JSON.parse(raiz.dataset.tiles || '{}'); } catch (e) {}
			L.tileLayer(cfg.url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: cfg.maxZoom || 18,
				subdomains: cfg.subdomains || 'abc',
				attribution: cfg.attribution || '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
				referrerPolicy: 'strict-origin-when-cross-origin'
			}).addTo(mapa);
		},
		activar: function (mapa) {
			L.control.zoom({ position: 'bottomright', zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(mapa);
			var cont = mapa.getContainer();
			var aviso = document.createElement('div');
			aviso.textContent = 'Usa Ctrl + rueda para ampliar';
			aviso.style.cssText = 'position:absolute;inset:0;z-index:1200;display:flex;align-items:center;justify-content:center;padding:12px;background:rgba(16,40,28,.45);color:#fff;font-size:16px;font-weight:600;line-height:1.3;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s';
			if (L.Browser.mobile) { aviso.style.display = 'none'; }
			cont.appendChild(aviso);
			var t = 0, ultimo = 0;
			cont.addEventListener('wheel', function (e) {
				if (e.ctrlKey || e.metaKey) {
					e.preventDefault();
					var ahora = Date.now();
					if (ahora - ultimo < 200) { return; }
					ultimo = ahora;
					mapa.setZoomAround(mapa.mouseEventToContainerPoint(e), mapa.getZoom() + (e.deltaY < 0 ? 1 : -1));
				} else {
					aviso.style.opacity = '1';
					clearTimeout(t);
					t = setTimeout(function () { aviso.style.opacity = '0'; }, 1200);
				}
			}, { passive: false });
		}
	};
})();

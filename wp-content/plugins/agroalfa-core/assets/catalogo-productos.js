(function () {
	'use strict';
	var raiz = document.querySelector('[data-apr]');
	if (!raiz || !window.fetch) { return; }

	var form = raiz.querySelector('[data-apr-form]');
	var grid = raiz.querySelector('[data-apr-grid]');
	var pag = raiz.querySelector('[data-apr-pag]');
	var resumen = raiz.querySelector('[data-apr-resumen]');
	var orden = raiz.querySelector('[data-apr-orden]');
	var limpiar = raiz.querySelector('[data-apr-limpiar]');
	var abrir = raiz.querySelector('[data-apr-abrir]');
	var abrirTxt = raiz.querySelector('[data-apr-abrir-txt]');
	var overlay = raiz.querySelector('[data-apr-overlay]');
	var cerrar = raiz.querySelector('[data-apr-cerrar]');
	var aplicar = raiz.querySelector('[data-apr-aplicar]');
	var totalEl = raiz.querySelector('[data-apr-total]');
	var totalTxt = raiz.querySelector('[data-apr-total-txt]');
	var pp = parseInt(raiz.dataset.pp, 10) || 12;
	var ordenDefecto = raiz.dataset.ordenDefecto || 'recientes';
	var pendiente = 0;
	var temporizador;

	function marcados(nombre) {
		return Array.prototype.map.call(form.querySelectorAll('input[name="' + nombre + '[]"]:checked'), function (i) { return i.value; });
	}

	function estado(pagina) {
		return { familia: marcados('fam'), cultivo: marcados('cul'), orden: orden ? orden.value : ordenDefecto, pagina: pagina || 1 };
	}

	function consulta(e) {
		var p = new URLSearchParams();
		if (e.familia.length) { p.set('fam', e.familia.join(',')); }
		if (e.cultivo.length) { p.set('cul', e.cultivo.join(',')); }
		if (e.orden !== ordenDefecto) { p.set('orden', e.orden); }
		if (e.pagina > 1) { p.set('pag', e.pagina); }
		return p;
	}

	function skeleton() {
		var s = '';
		for (var i = 0; i < pp; i++) { s += '<li class="apr__sk" aria-hidden="true"><i></i><i></i><i></i><i></i></li>'; }
		grid.innerHTML = s;
		grid.setAttribute('aria-busy', 'true');
	}

	function marcarVacia(fila, n) {
		if (!fila) { return; }
		var input = fila.querySelector('input');
		var vacia = !n && !input.checked;
		fila.classList.toggle('is-vacia', vacia);
		input.disabled = vacia;
		if (vacia) {
			input.setAttribute('aria-disabled', 'true');
		} else {
			input.removeAttribute('aria-disabled');
		}
	}

	function cargar(e, empujar) {
		var q = consulta(e);
		var url = raiz.dataset.base + (q.toString() ? '?' + q.toString() : '');
		if (empujar) { history.pushState(e, '', url); }
		if (limpiar) { limpiar.classList.toggle('is-oculto', !(e.familia.length || e.cultivo.length)); }
		var api = new URLSearchParams(q);
		api.set('action', 'agroalfa_productos');
		api.set('orden', e.orden);
		api.set('pp', pp);
		api.set('base', raiz.dataset.base);
		if (raiz.dataset.baseFam) { api.set('bf', raiz.dataset.baseFam); }
		if (raiz.dataset.baseCul) { api.set('bc', raiz.dataset.baseCul); }
		var id = ++pendiente;
		skeleton();
		fetch(raiz.dataset.ajax + '?' + api.toString(), { credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); })
			.then(function (d) {
				if (id !== pendiente) { return; }
				grid.innerHTML = d.tarjetas;
				grid.removeAttribute('aria-busy');
				pag.innerHTML = d.paginacion;
				resumen.innerHTML = d.resumen;
				if (totalEl) { totalEl.textContent = d.total; }
				if (totalTxt) { totalTxt.textContent = d.total === 1 ? 'producto' : 'productos'; }
				Array.prototype.forEach.call(document.querySelectorAll('[data-cuenta]'), function (el) {
					var k = el.dataset.cuenta.split(':');
					var n = (d.contadores[k[0]] && d.contadores[k[0]][k[1]]) || 0;
					el.textContent = n;
					if (k[0] === 'familia') { marcarVacia(el.closest('.apr__check'), n); }
				});
			})
			.catch(function () {
				// Si falla el AJAX, se usa la pagina normal con los filtros en la URL.
				if (id === pendiente) { window.location.href = url; }
			});
	}

	function alCambiar() {
		clearTimeout(temporizador);
		temporizador = setTimeout(function () { cargar(estado(1), true); }, 120);
	}

	form.addEventListener('change', alCambiar);
	if (orden) { orden.addEventListener('change', alCambiar); }
	form.addEventListener('submit', function (ev) { ev.preventDefault(); cargar(estado(1), true); });

	function limpiarTodo() {
		Array.prototype.forEach.call(form.querySelectorAll('input:checked'), function (i) { i.checked = false; });
		cargar(estado(1), true);
	}

	if (limpiar) {
		limpiar.addEventListener('click', function (ev) { ev.preventDefault(); limpiarTodo(); });
	}

	grid.addEventListener('click', function (ev) {
		if (ev.target.closest('[data-apr-limpiar-vacio]')) { limpiarTodo(); }
	});

	pag.addEventListener('click', function (ev) {
		var a = ev.target.closest('a[data-pagina]');
		if (!a) { return; }
		ev.preventDefault();
		cargar(estado(parseInt(a.dataset.pagina, 10)), true);
		var arriba = raiz.getBoundingClientRect().top + window.pageYOffset - 130;
		window.scrollTo({ top: Math.max(0, arriba), behavior: 'smooth' });
	});

	window.addEventListener('popstate', function () {
		var p = new URLSearchParams(location.search);
		var f = (p.get('fam') || '').split(',');
		var c = (p.get('cul') || '').split(',');
		Array.prototype.forEach.call(form.querySelectorAll('input[type=checkbox]'), function (i) {
			i.checked = (i.name === 'fam[]' ? f : c).indexOf(i.value) > -1;
		});
		if (orden) { orden.value = p.get('orden') || ordenDefecto; }
		cargar({ familia: marcados('fam'), cultivo: marcados('cul'), orden: orden ? orden.value : ordenDefecto, pagina: parseInt(p.get('pag'), 10) || 1 }, false);
	});

	var movil = window.matchMedia('(max-width: 767px)');

	var portal = null;
	var retorno;

	// El panel y el fondo se mueven al final del body mientras estan abiertos:
	// asi ningun header ni boton flotante del sitio queda por encima.
	function aPortal() {
		if (!portal) {
			portal = document.createElement('div');
			portal.className = 'apr apr--portal';
		}
		if (!portal.parentNode) { document.body.appendChild(portal); }
		portal.appendChild(overlay);
		portal.appendChild(form);
	}

	function deVuelta() {
		clearTimeout(retorno);
		if (form.parentNode === raiz) { return; }
		raiz.insertBefore(form, raiz.querySelector('.apr__resultados'));
		raiz.insertBefore(overlay, raiz.firstChild);
		if (portal && portal.parentNode) { portal.parentNode.removeChild(portal); }
	}

	function abrirPanel(si) {
		clearTimeout(retorno);
		if (si) { aPortal(); }
		raiz.classList.toggle('is-abierto', si);
		if (portal) { portal.classList.toggle('is-abierto', si); }
		document.documentElement.classList.toggle('apr-bloqueado', si);
		if (abrir) { abrir.setAttribute('aria-expanded', si ? 'true' : 'false'); }
		if (abrirTxt) { abrirTxt.textContent = si ? 'Cerrar' : abrirTxt.dataset.txtAbrir; }
		if (si && cerrar) { cerrar.focus(); }
		if (!si) {
			if (abrir && movil.matches) { abrir.focus(); }
			retorno = setTimeout(deVuelta, 320);
		}
	}

	if (abrir) {
		abrir.addEventListener('click', function () { abrirPanel(!raiz.classList.contains('is-abierto')); });
	}
	[overlay, cerrar, aplicar].forEach(function (el) {
		if (el) { el.addEventListener('click', function () { abrirPanel(false); }); }
	});
	document.addEventListener('keydown', function (ev) {
		if (ev.key === 'Escape' && raiz.classList.contains('is-abierto')) { abrirPanel(false); }
	});
	window.addEventListener('resize', function () {
		if (!movil.matches) {
			if (raiz.classList.contains('is-abierto')) { abrirPanel(false); }
			deVuelta();
		}
	});
})();

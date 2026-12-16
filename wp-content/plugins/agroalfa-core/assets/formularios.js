(function () {
	'use strict';

	var TODOS = ['nombre', 'empresa', 'telefono', 'correo', 'departamento', 'pais', 'registrado', 'mensaje', 'privacidad'];
	var SEGUNDOS_MODAL = 8;
	var ICONO = '<svg viewBox="0 0 64 64" width="56" height="56" aria-hidden="true"><circle cx="32" cy="32" r="32" fill="#e5f6ee"/><path d="M32 50V30" stroke="#009764" stroke-width="3.5" stroke-linecap="round" fill="none"/><path d="M32 33C32 22 24 16 14 16c0 11 7 18 18 17z" fill="#00AD69"/><path d="M32 29c0-9 6-15 17-15 0 10-6 16-17 15z" fill="#009764"/><path d="M24 50h16" stroke="#F98E2B" stroke-width="3.5" stroke-linecap="round"/></svg>';

	/* ---------- Modal ---------- */
	var modal, temporizador, foco;

	function cerrarModal() {
		if (!modal) return;
		clearTimeout(temporizador);
		modal.classList.remove('is-abierto');
		modal.hidden = true;
		if (foco && foco.focus) foco.focus();
	}

	function abrirModal(texto) {
		if (!modal) {
			modal = document.createElement('div');
			modal.className = 'afm-modal';
			modal.hidden = true;
			modal.innerHTML = '<div class="afm-modal__caja" role="dialog" aria-modal="true" aria-labelledby="afm-modal-txt" tabindex="-1">' +
				'<button type="button" class="afm-modal__x" aria-label="Cerrar mensaje">&times;</button>' +
				'<div class="afm-modal__icono">' + ICONO + '</div>' +
				'<p class="afm-modal__txt" id="afm-modal-txt"></p>' +
				'<span class="afm-modal__barra" aria-hidden="true"></span></div>';
			document.body.appendChild(modal);
			modal.addEventListener('click', function (e) {
				if (e.target === modal || e.target.closest('.afm-modal__x')) cerrarModal();
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && !modal.hidden) cerrarModal();
			});
		}
		foco = document.activeElement;
		modal.querySelector('.afm-modal__txt').textContent = texto;
		var barra = modal.querySelector('.afm-modal__barra');
		barra.style.animation = 'none';
		void barra.offsetWidth;
		barra.style.animation = 'afm-barra ' + SEGUNDOS_MODAL + 's linear forwards';
		modal.hidden = false;
		modal.classList.add('is-abierto');
		modal.querySelector('.afm-modal__caja').focus();
		clearTimeout(temporizador);
		temporizador = setTimeout(cerrarModal, SEGUNDOS_MODAL * 1000);
	}

	/* ---------- Autocompletado propio (país) ---------- */
	function norm(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
	function combo(input) {
		var lista = input.parentNode.querySelector('.afm__lista');
		var items = [].slice.call(lista.children);
		var activo = -1;
		function visibles() { return items.filter(function (li) { return !li.hidden; }); }
		function marcar(n) {
			var v = visibles();
			items.forEach(function (li) { li.classList.remove('is-activo'); });
			activo = v.length ? (n + v.length) % v.length : -1;
			if (activo > -1) { v[activo].classList.add('is-activo'); v[activo].scrollIntoView({ block: 'nearest' }); }
		}
		function abrir(si) {
			lista.hidden = !si;
			input.setAttribute('aria-expanded', si ? 'true' : 'false');
			if (!si) activo = -1;
		}
		function filtrar() {
			var q = norm(input.value.trim());
			items.forEach(function (li) { li.hidden = q !== '' && norm(li.textContent).indexOf(q) !== 0 && norm(li.textContent).indexOf(' ' + q) < 0; });
			activo = -1;
			items.forEach(function (li) { li.classList.remove('is-activo'); });
			var exacto = q !== '' && items.some(function (li) { return norm(li.textContent) === q; });
			abrir(!exacto && visibles().length > 0);
		}
		function elegir(li) {
			input.value = li.textContent;
			abrir(false);
			input.dispatchEvent(new Event('input', { bubbles: true }));
		}
		input.addEventListener('input', filtrar);
		input.addEventListener('focus', filtrar);
		input.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				if (lista.hidden) filtrar();
				marcar(activo + (e.key === 'ArrowDown' ? 1 : -1));
			} else if (e.key === 'Enter' && !lista.hidden && activo > -1) {
				e.preventDefault();
				elegir(visibles()[activo]);
			} else if (e.key === 'Escape' || e.key === 'Tab') {
				abrir(false);
			}
		});
		lista.addEventListener('mousedown', function (e) {
			var li = e.target.closest('li');
			if (li) { e.preventDefault(); elegir(li); }
		});
		input.addEventListener('blur', function () { abrir(false); });
	}

	/* ---------- Formulario ---------- */
	function iniciar(f) {
		var estado = f.querySelector('[data-afm-estado]');
		var boton = f.querySelector('.afm__boton');
		var esperas = {};
		var CAMPOS = TODOS.filter(function (n) { return f.elements[n]; });
		var c = f.querySelector('[data-afm-combo]');
		if (c) combo(c);

		function quitarError(el) {
			var c = el.closest('.afm__campo');
			c.classList.remove('is-error');
			el.removeAttribute('aria-invalid');
			var m = c.querySelector('.afm__error');
			if (m) m.remove();
		}
		function marcar(nombre, texto) {
			var el = f.elements[nombre];
			if (!el) return;
			quitarError(el);
			var c = el.closest('.afm__campo');
			c.classList.add('is-error');
			el.setAttribute('aria-invalid', 'true');
			var m = document.createElement('span');
			m.className = 'afm__error';
			m.textContent = texto;
			c.appendChild(m);
		}
		/* Devuelve el texto del error o '' si el campo es válido. */
		function error(nombre) {
			var el = f.elements[nombre];
			if (el.type === 'checkbox') return el.checked ? '' : 'Debe aceptar la política de privacidad para continuar.';
			var v = el.value.trim();
			if (!v) return 'Este campo es obligatorio.';
			if (nombre === 'nombre' && v.length < 3) return 'Escribe tu nombre completo.';
			if (nombre === 'telefono' && v.replace(/\D/g, '').length < 8) return 'Escribe un teléfono válido.';
			if (nombre === 'correo' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Escribe un correo válido.';
			if (nombre === 'pais' && v.length < 3) return 'Escriba su país.';
			if (nombre === 'empresa' && v.length < 2) return 'Escriba el nombre de la empresa.';
			if (nombre === 'mensaje' && v.length < 5) return 'Cuéntanos en qué podemos ayudarte.';
			return '';
		}
		function validar(nombre) {
			var e = error(nombre);
			if (e) marcar(nombre, e); else quitarError(f.elements[nombre]);
			return !e;
		}
		function limpiarTodo() {
			CAMPOS.forEach(function (n) { quitarError(f.elements[n]); });
		}

		/* Al corregir un campo con error: 1 s después de dejar de escribir se vuelve a validar de verdad. */
		CAMPOS.forEach(function (n) {
			var el = f.elements[n];
			var evento = (el.tagName === 'SELECT' || el.type === 'checkbox') ? 'change' : 'input';
			el.addEventListener(evento, function () {
				if (!el.closest('.afm__campo').classList.contains('is-error')) return;
				clearTimeout(esperas[n]);
				esperas[n] = setTimeout(function () { validar(n); }, evento === 'change' ? 0 : 1000);
			});
		});

		f.addEventListener('submit', function (e) {
			e.preventDefault();
			estado.className = 'afm__estado';
			estado.textContent = '';
			var primero = null;
			CAMPOS.forEach(function (n) {
				if (!validar(n) && !primero) primero = f.elements[n];
			});
			if (primero) { primero.focus(); return; }

			f.classList.add('is-enviando');
			boton.disabled = true;
			fetch(agroalfaForm.url, { method: 'POST', body: new FormData(f), credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (r) {
					if (r.success) {
						limpiarTodo();
						f.reset();
						abrirModal(r.data.mensaje);
					} else {
						var d = r.data || {};
						if (d.campos) Object.keys(d.campos).forEach(function (k) { marcar(k, d.campos[k]); });
						estado.className = 'afm__estado is-error';
						estado.textContent = d.mensaje || 'No se pudo enviar. Inténtalo de nuevo.';
					}
				})
				.catch(function () {
					estado.className = 'afm__estado is-error';
					estado.textContent = 'Sin conexión. Revisa tu internet e inténtalo de nuevo.';
				})
				.finally(function () {
					f.classList.remove('is-enviando');
					boton.disabled = false;
				});
		});
	}

	document.querySelectorAll('[data-afm]').forEach(iniciar);
})();

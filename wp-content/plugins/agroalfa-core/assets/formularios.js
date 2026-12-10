(function () {
	'use strict';
	document.querySelectorAll('[data-afm]').forEach(function (f) {
		var estado = f.querySelector('[data-afm-estado]');
		var boton = f.querySelector('.afm__boton');

		function limpiar() {
			f.querySelectorAll('.afm__campo.is-error').forEach(function (c) {
				c.classList.remove('is-error');
				var m = c.querySelector('.afm__error');
				if (m) m.remove();
			});
		}
		function marcar(nombre, texto) {
			var el = f.elements[nombre];
			if (!el) return;
			var c = el.closest('.afm__campo');
			c.classList.add('is-error');
			el.setAttribute('aria-invalid', 'true');
			var m = document.createElement('span');
			m.className = 'afm__error';
			m.textContent = texto;
			c.appendChild(m);
		}
		function validarLocal() {
			var primero = null;
			['nombre', 'telefono', 'correo', 'departamento', 'mensaje'].forEach(function (n) {
				var el = f.elements[n];
				if (!el.checkValidity() || !el.value.trim()) {
					marcar(n, el.type === 'email' && el.value ? 'Escribe un correo válido.' : 'Este campo es obligatorio.');
					if (!primero) primero = el;
				}
			});
			if (primero) primero.focus();
			return !primero;
		}

		f.addEventListener('submit', function (e) {
			e.preventDefault();
			limpiar();
			estado.className = 'afm__estado';
			estado.textContent = '';
			if (!validarLocal()) return;

			f.classList.add('is-enviando');
			boton.disabled = true;
			fetch(agroalfaForm.url, { method: 'POST', body: new FormData(f), credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (r) {
					if (r.success) {
						f.reset();
						estado.className = 'afm__estado is-ok';
						estado.textContent = r.data.mensaje;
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
	});
})();

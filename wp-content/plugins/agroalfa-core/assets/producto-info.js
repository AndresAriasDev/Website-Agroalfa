(function () {
	'use strict';
	Array.prototype.forEach.call(document.querySelectorAll('[data-aa-pi]'), function (raiz) {
		var tabs = Array.prototype.slice.call(raiz.querySelectorAll('[role="tab"]'));
		var paneles = Array.prototype.slice.call(raiz.querySelectorAll('[role="tabpanel"]'));
		if (!tabs.length) { return; }
		raiz.classList.add('is-js');

		function activar(i, foco) {
			tabs.forEach(function (t, k) {
				var on = k === i;
				t.classList.toggle('is-activa', on);
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.tabIndex = on ? 0 : -1;
				paneles[k].classList.toggle('is-activa', on);
			});
			if (foco) { tabs[i].focus(); }
		}

		tabs.forEach(function (t, i) {
			t.addEventListener('click', function () { activar(i, false); });
			t.addEventListener('keydown', function (ev) {
				var n = tabs.length, k = null;
				if (ev.key === 'ArrowRight') { k = (i + 1) % n; }
				else if (ev.key === 'ArrowLeft') { k = (i - 1 + n) % n; }
				else if (ev.key === 'Home') { k = 0; }
				else if (ev.key === 'End') { k = n - 1; }
				if (k !== null) { ev.preventDefault(); activar(k, true); }
			});
		});
	});
})();

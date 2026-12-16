document.addEventListener('click', function (e) {
	var b = e.target.closest('[data-agb-copiar]');
	if (!b) return;
	var url = b.getAttribute('data-agb-copiar');
	var t = b.querySelector('span');
	function listo() {
		t.textContent = 'Enlace copiado';
		clearTimeout(b._agb);
		b._agb = setTimeout(function () { t.textContent = 'Copiar enlace'; }, 2000);
	}
	function manual() { window.prompt('Copiá el enlace:', url); }
	if (navigator.clipboard && window.isSecureContext) {
		navigator.clipboard.writeText(url).then(listo, manual);
	} else {
		manual();
	}
});

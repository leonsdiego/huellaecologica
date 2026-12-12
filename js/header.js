/* Huella Ecológica: menú del encabezado en tablet y móvil.
   Sin dependencias. Abre y cierra el panel, mantiene el foco dentro mientras
   está abierto, cierra con Escape o tocando fuera y devuelve el foco al botón. */
(function () {
	'use strict';

	function init() {
		var header = document.querySelector('.he-header');
		var toggle = document.querySelector('.he-menu-btn');
		var layer = document.getElementById('he-menu');
		if (!header || !toggle || !layer) { return; }

		var panel = layer.querySelector('.he-drawer');
		var overlay = layer.querySelector('.he-drawer-overlay');
		var closeBtn = layer.querySelector('.he-drawer-close');
		if (!panel || !overlay || !closeBtn) { return; }
		var desktop = window.matchMedia('(min-width: 1240px)');
		var focusable = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

		function isOpen() {
			return !layer.hasAttribute('hidden');
		}

		function open() {
			layer.removeAttribute('hidden');
			toggle.setAttribute('aria-expanded', 'true');
			document.body.classList.add('he-menu-open');
			closeBtn.focus();
		}

		function close(returnFocus) {
			if (!isOpen()) { return; }
			layer.setAttribute('hidden', '');
			toggle.setAttribute('aria-expanded', 'false');
			document.body.classList.remove('he-menu-open');
			if (returnFocus) { toggle.focus(); }
		}

		toggle.addEventListener('click', function () {
			if (isOpen()) { close(true); } else { open(); }
		});
		closeBtn.addEventListener('click', function () { close(true); });
		overlay.addEventListener('click', function () { close(true); });

		layer.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' || e.key === 'Esc') {
				e.preventDefault();
				close(true);
				return;
			}
			if (e.key !== 'Tab') { return; }
			var items = panel.querySelectorAll(focusable);
			if (!items.length) { return; }
			var first = items[0];
			var last = items[items.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		});

		// Si la ventana crece hasta escritorio con el panel abierto, se cierra.
		var onChange = function (mq) { if (mq.matches) { close(false); } };
		if (desktop.addEventListener) {
			desktop.addEventListener('change', onChange);
		} else if (desktop.addListener) {
			desktop.addListener(onChange);
		}

		// Solo ahora, con todo conectado, se pasa del respaldo al menú compacto.
		header.classList.add('he-js');
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();

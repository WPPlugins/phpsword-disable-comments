/**
 * Interactive effects for the "More Plugins" cards and Learn More buttons (vanilla JS, zero jQuery).
 */
(function () {
	'use strict';

	function prefersReducedMotion() {
		return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	function initCardReveal() {
		var cards = document.querySelectorAll('.pk-mp-card');
		if (!cards.length || prefersReducedMotion()) {
			return;
		}

		Array.prototype.forEach.call(cards, function (card, index) {
			card.classList.add('pk-mp-card-animate');
			window.setTimeout(function () {
				card.classList.add('pk-mp-card-visible');
			}, 60 + index * 90);
		});
	}

	function initButtonEffects() {
		var buttons = document.querySelectorAll('.pk-mp-learn-more-btn');
		if (!buttons.length) {
			return;
		}

		var reducedMotion = prefersReducedMotion();

		Array.prototype.forEach.call(buttons, function (btn) {
			// Cursor-tracking radial spotlight & subtle magnetic lift.
			btn.addEventListener('mousemove', function (e) {
				var rect = btn.getBoundingClientRect();
				var x = e.clientX - rect.left;
				var y = e.clientY - rect.top;

				btn.style.setProperty('--pk-btn-x', x + 'px');
				btn.style.setProperty('--pk-btn-y', y + 'px');

				if (!reducedMotion) {
					var dx = ((x / rect.width) - 0.5) * 4;
					var dy = ((y / rect.height) - 0.5) * 3;
					btn.style.transform = 'translate(' + dx.toFixed(2) + 'px, ' + (dy - 2).toFixed(2) + 'px)';
				}
			});

			btn.addEventListener('mouseleave', function () {
				btn.style.transform = '';
				btn.style.setProperty('--pk-btn-x', '50%');
				btn.style.setProperty('--pk-btn-y', '50%');
			});

			// Click ripple wave animation.
			btn.addEventListener('pointerdown', function (e) {
				if (reducedMotion) {
					return;
				}

				var rect = btn.getBoundingClientRect();
				var size = Math.max(rect.width, rect.height) * 0.45;
				var ripple = document.createElement('span');
				ripple.className = 'pk-mp-ripple';
				ripple.style.width = size + 'px';
				ripple.style.height = size + 'px';
				ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
				ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';

				btn.appendChild(ripple);
				window.setTimeout(function () {
					if (ripple.parentNode) {
						ripple.parentNode.removeChild(ripple);
					}
				}, 650);
			});
		});
	}

	function boot() {
		initCardReveal();
		initButtonEffects();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();

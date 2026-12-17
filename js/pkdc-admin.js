(function () {
	'use strict';

	function onReady(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function bindCustomRowToggle(selectId, rowSelector) {
		var selectEl = document.getElementById(selectId);
		var rows = document.querySelectorAll(rowSelector);

		if (!selectEl || !rows.length) {
			return;
		}

		function updateVisibility() {
			var isCustom = selectEl.value === 'custom';
			Array.prototype.forEach.call(rows, function (row) {
				row.hidden = !isCustom;
				row.style.display = isCustom ? '' : 'none';
			});
		}

		selectEl.addEventListener('change', updateVisibility);
		updateVisibility();
	}

	onReady(function () {
		bindCustomRowToggle('pkdc_comments_mode', '.pkdc-custom-comments-row');
		bindCustomRowToggle('pkdc_pings_mode', '.pkdc-custom-pings-row');
	});
})();

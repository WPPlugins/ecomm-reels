(function () {
	function init(box) {
		const list = box.querySelector('[data-reelswp-prb-list]');

		if (!list) {
			return;
		}

		function syncMode() {
			const picked = box.querySelector('input[type="radio"]:checked');
			list.hidden = !picked || 'custom' !== picked.value;
		}

		box.addEventListener('change', function (event) {
			if ('radio' === event.target.type) {
				syncMode();
			}
		});

		list.addEventListener('click', function (event) {
			const button = event.target.closest('[data-reelswp-move]');

			if (!button) {
				return;
			}

			const item = button.closest('li');
			const up = 'up' === button.getAttribute('data-reelswp-move');
			const sibling = up ? item.previousElementSibling : item.nextElementSibling;

			if (!sibling) {
				return;
			}

			list.insertBefore(item, up ? sibling : sibling.nextElementSibling);
			button.focus();
		});

		syncMode();
	}

	document.querySelectorAll('[data-reelswp-prb]').forEach(init);
})();

(function () {
	if (!window.inlineEditPost || 'function' !== typeof window.inlineEditPost.edit) {
		return;
	}

	const edit = window.inlineEditPost.edit;

	window.inlineEditPost.edit = function (id) {
		const result = edit.apply(this, arguments);
		const postId = 'object' === typeof id ? parseInt(this.getId(id), 10) : parseInt(id, 10);
		const saved = document.getElementById('reelswp-inline-' + postId);
		const select = document.querySelector('#edit-' + postId + ' select[name="reelswp_product_reels_show"]');

		if (saved && select) {
			select.value = saved.getAttribute('data-show') || 'default';
		}

		return result;
	};
})();

(function () {
	'use strict';

	document.querySelectorAll('.sn-form').forEach(function (form) {
		var box = form.closest('.sn-box');
		var msg = box.querySelector('.sn-box__msg');
		var button = form.querySelector('button');

		var show = function (text, type) {
			msg.textContent = text;
			msg.className = 'sn-box__msg is-' + type;
		};

		form.addEventListener('submit', function (event) {
			event.preventDefault();

			var email = form.email.value.trim();
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
				show('لطفاً یک ایمیل معتبر وارد کنید.', 'error');
				form.email.focus();
				return;
			}

			var data = new FormData(form);
			data.append('action', 'sn_subscribe');
			data.append('nonce', snData.nonce);

			button.disabled = true;

			fetch(snData.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (response) { return response.json(); })
				.then(function (result) {
					var text = (result.data && result.data.message) || snData.error;
					show(text, result.success ? 'success' : 'error');
					if (result.success) {
						form.style.display = 'none';
					}
				})
				.catch(function () { show(snData.error, 'error'); })
				.finally(function () { button.disabled = false; });
		});
	});
})();

(function () {
	'use strict';

	function initQuickInstall() {
		var forms = document.querySelectorAll('.wp-quick-install-form');
		forms.forEach(function (form) {
			if (form.dataset.quickInstallReady === '1') {
				return;
			}

			var input = form.querySelector('input[type="file"]');
			var zone = form.querySelector('.wp-quick-install-dropzone');
			var filename = form.querySelector('.wp-quick-install-filename');
			var submit = form.querySelector('.wp-quick-install-submit');
			if (!input || !zone || !filename || !submit) {
				return;
			}

			form.dataset.quickInstallReady = '1';
			var type = form.getAttribute('data-quick-install-type');
			var installLabel = type === 'theme' ? WPQuickInstall.installTheme : WPQuickInstall.installPlugin;

			function setInvalid() {
				zone.classList.remove('has-file');
				zone.classList.add('is-invalid');
				filename.textContent = WPQuickInstall.invalid;
				submit.disabled = true;
				submit.textContent = WPQuickInstall.choose;
				input.value = '';
			}

			function setFile(file) {
				if (!file) {
					return;
				}
				if (!/\.zip$/i.test(file.name)) {
					setInvalid();
					return;
				}

				zone.classList.remove('is-invalid');
				zone.classList.add('has-file');
				filename.textContent = WPQuickInstall.selected + ' ' + file.name;
				submit.disabled = false;
				submit.textContent = installLabel;
			}

			input.addEventListener('change', function () {
				setFile(input.files && input.files[0]);
			});

			['dragenter', 'dragover'].forEach(function (eventName) {
				zone.addEventListener(eventName, function (event) {
					event.preventDefault();
					event.stopPropagation();
					zone.classList.add('is-dragover');
				});
			});

			['dragleave', 'drop'].forEach(function (eventName) {
				zone.addEventListener(eventName, function (event) {
					event.preventDefault();
					event.stopPropagation();
					zone.classList.remove('is-dragover');
				});
			});

			zone.addEventListener('drop', function (event) {
				var files = event.dataTransfer && event.dataTransfer.files;
				if (!files || !files.length) {
					return;
				}
				try {
					var transfer = new DataTransfer();
					transfer.items.add(files[0]);
					input.files = transfer.files;
					setFile(files[0]);
				} catch (error) {
					setInvalid();
				}
			});

			zone.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					input.click();
				}
			});

			form.addEventListener('submit', function (event) {
				if (!input.files || !input.files.length || !/\.zip$/i.test(input.files[0].name)) {
					event.preventDefault();
					setInvalid();
				}
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initQuickInstall);
	} else {
		initQuickInstall();
	}
}());

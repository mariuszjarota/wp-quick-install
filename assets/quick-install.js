(function () {
	'use strict';

	function initQuickInstall() {
		var form = document.querySelector('.upload-plugin form.wp-upload-form');
		if (!form || form.dataset.quickInstallReady === '1') {
			return;
		}

		var input = form.querySelector('input[type="file"][name="pluginzip"]');
		var submit = form.querySelector('input[type="submit"], button[type="submit"]');
		if (!input || !submit) {
			return;
		}

		form.dataset.quickInstallReady = '1';
		input.accept = '.zip,application/zip';
		input.setAttribute('aria-label', WPQuickInstall.selectPrompt);

		var zone = document.createElement('label');
		zone.className = 'wp-quick-install-dropzone';
		zone.setAttribute('for', input.id || 'pluginzip');
		zone.tabIndex = 0;
		zone.innerHTML =
			'<span class="wp-quick-install-icon" aria-hidden="true">↑</span>' +
			'<strong class="wp-quick-install-title"></strong>' +
			'<span class="wp-quick-install-hint"></span>' +
			'<span class="wp-quick-install-filename" aria-live="polite"></span>';

		zone.querySelector('.wp-quick-install-title').textContent = WPQuickInstall.selectPrompt;
		zone.querySelector('.wp-quick-install-hint').textContent = 'ZIP';

		input.classList.add('wp-quick-install-file-input');
		form.insertBefore(zone, input);
		form.appendChild(submit);
		submit.value = WPQuickInstall.install;
		submit.disabled = true;
		submit.classList.add('button-primary', 'wp-quick-install-submit');

		function setFile(file) {
			if (!file) {
				return;
			}
			if (!/\.zip$/i.test(file.name)) {
				zone.classList.add('is-invalid');
				zone.querySelector('.wp-quick-install-filename').textContent = WPQuickInstall.invalid;
				submit.disabled = true;
				input.value = '';
				return;
			}

			zone.classList.remove('is-invalid');
			zone.classList.add('has-file');
			zone.querySelector('.wp-quick-install-filename').textContent =
				WPQuickInstall.selected + ' ' + file.name;
			submit.disabled = false;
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
				zone.querySelector('.wp-quick-install-filename').textContent = WPQuickInstall.invalid;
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
				zone.classList.add('is-invalid');
				zone.querySelector('.wp-quick-install-filename').textContent = WPQuickInstall.invalid;
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initQuickInstall);
	} else {
		initQuickInstall();
	}
}());

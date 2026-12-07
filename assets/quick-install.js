(function () {
	'use strict';

	function initQuickInstall() {
		document.querySelectorAll('.wp-quick-install-form').forEach(function (form) {
			if (form.dataset.quickInstallReady === '1') return;
			var input = form.querySelector('input[type="file"]');
			var zone = form.querySelector('.wp-quick-install-dropzone');
			var filename = form.querySelector('.wp-quick-install-filename');
			var submit = form.querySelector('.wp-quick-install-submit');
			if (!input || !zone || !filename || !submit) return;
			form.dataset.quickInstallReady = '1';

			function update(files) {
				if (!files || !files.length) {
					zone.classList.remove('has-file', 'is-invalid');
					filename.textContent = '';
					submit.disabled = true;
					submit.textContent = WPQuickInstall.choose;
					return;
				}
				var invalid = Array.prototype.filter.call(files, function (file) { return !/\.zip$/i.test(file.name); });
				if (invalid.length) {
					zone.classList.remove('has-file');
					zone.classList.add('is-invalid');
					filename.textContent = WPQuickInstall.invalid + ' ' + invalid.map(function (f) { return f.name; }).join(', ');
					submit.disabled = true;
					submit.textContent = WPQuickInstall.choose;
					return;
				}
				zone.classList.remove('is-invalid');
				zone.classList.add('has-file');
				filename.textContent = WPQuickInstall.selectedMany + ' ' + Array.prototype.map.call(files, function (f) { return f.name; }).join(', ');
				submit.disabled = false;
				submit.textContent = files.length > 1 ? WPQuickInstall.installMany + ' (' + files.length + ')' : (form.dataset.quickInstallType === 'theme' ? WPQuickInstall.installTheme : WPQuickInstall.installPlugin);
			}

			input.addEventListener('change', function () { update(input.files); });
			['dragenter', 'dragover'].forEach(function (name) {
				zone.addEventListener(name, function (event) {
					event.preventDefault(); event.stopPropagation(); zone.classList.add('is-dragover');
				});
			});
			['dragleave', 'drop'].forEach(function (name) {
				zone.addEventListener(name, function (event) {
					event.preventDefault(); event.stopPropagation(); zone.classList.remove('is-dragover');
				});
			});
			zone.addEventListener('drop', function (event) {
				var files = event.dataTransfer && event.dataTransfer.files;
				if (!files || !files.length) return;
				try {
					var transfer = new DataTransfer();
					Array.prototype.forEach.call(files, function (file) { transfer.items.add(file); });
					input.files = transfer.files;
					update(input.files);
				} catch (error) {
					filename.textContent = WPQuickInstall.invalid;
					submit.disabled = true;
				}
			});
			zone.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); input.click(); }
			});
			form.addEventListener('submit', function (event) {
				if (!input.files || !input.files.length || Array.prototype.some.call(input.files, function (f) { return !/\.zip$/i.test(f.name); })) {
					event.preventDefault(); update([]);
				}
			});
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initQuickInstall);
	else initQuickInstall();
}());

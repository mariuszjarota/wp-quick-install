(function () {
	'use strict';

	function initQuickInstall() {
		document.querySelectorAll('.wp-quick-install-form').forEach(function (form) {
			if (form.dataset.quickInstallReady === '1') return;
			var input = form.querySelector('input[type="file"]');
			var zone = form.querySelector('.wp-quick-install-dropzone');
			var filename = form.querySelector('.wp-quick-install-filename');
			var submit = form.querySelector('.wp-quick-install-submit');
			if (!input || !zone || !filename || !submit || typeof WPQuickInstall === 'undefined') return;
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
				submit.textContent = WPQuickInstall.installMany + (files.length > 1 ? ' (' + files.length + ')' : '');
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

			function request(data) {
				return fetch(WPQuickInstall.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: data,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				}).then(function (response) {
					return response.text().then(function (body) {
						var payload;
						try {
							payload = JSON.parse(body);
						} catch (parseError) {
							throw new Error(WPQuickInstall.installFailure);
						}
						if (!response.ok || !payload || !payload.success) {
							var message = payload && payload.data && payload.data.message;
							throw new Error(message || WPQuickInstall.installFailure);
						}
						return payload.data;
					});
				});
			}

			function createOverlay() {
				var overlay = document.createElement('div');
				overlay.className = 'wp-quick-install-overlay';
				overlay.setAttribute('role', 'presentation');
				overlay.innerHTML = '<section class="wp-quick-install-dialog" role="dialog" aria-modal="true" aria-labelledby="wpqi-dialog-title" tabindex="-1"><div class="wp-quick-install-spinner" aria-hidden="true"></div><h2 id="wpqi-dialog-title"></h2><p class="wp-quick-install-progress" aria-live="polite"></p><ol class="wp-quick-install-progress-list"></ol><div class="wp-quick-install-dialog-content"></div></section>';
				document.body.appendChild(overlay);
				document.body.classList.add('wp-quick-install-is-blocked');
				var dialog = overlay.querySelector('.wp-quick-install-dialog');
				var previousFocus = document.activeElement;
				dialog.focus();
				overlay.addEventListener('keydown', function (event) {
					if (event.key === 'Escape' || event.key === 'Tab') {
						if (event.key === 'Escape') { event.preventDefault(); return; }
						var focusable = overlay.querySelectorAll('button:not(:disabled), input:not(:disabled), [tabindex="0"]');
						if (document.activeElement === dialog && focusable.length) { event.preventDefault(); (event.shiftKey ? focusable[focusable.length - 1] : focusable[0]).focus(); return; }
						if (!focusable.length) { event.preventDefault(); dialog.focus(); return; }
						var first = focusable[0];
						var last = focusable[focusable.length - 1];
						if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
						else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
					}
				});
				return {
					overlay: overlay,
					dialog: dialog,
					title: overlay.querySelector('#wpqi-dialog-title'),
					progress: overlay.querySelector('.wp-quick-install-progress'),
					list: overlay.querySelector('.wp-quick-install-progress-list'),
					content: overlay.querySelector('.wp-quick-install-dialog-content'),
					close: function () {
						overlay.remove();
						document.body.classList.remove('wp-quick-install-is-blocked');
						if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
					}
				};
			}

			function addStatusItem(ui, file) {
				var item = document.createElement('li');
				item.textContent = file.name + ' — ' + WPQuickInstall.installing;
				item.setAttribute('aria-live', 'polite');
				ui.list.appendChild(item);
				return item;
			}

			function finish(ui, plugins) {
				ui.title.textContent = plugins.length && WPQuickInstall.canActivate ? WPQuickInstall.activationTitle : WPQuickInstall.installComplete;
				ui.dialog.querySelector('.wp-quick-install-spinner').hidden = true;
				ui.progress.textContent = WPQuickInstall.finish;
				ui.content.replaceChildren();
				if (!plugins.length || !WPQuickInstall.canActivate) {
					var empty = document.createElement('p');
					empty.textContent = plugins.length && !WPQuickInstall.canActivate ? WPQuickInstall.activationUnavailable : WPQuickInstall.noPlugins;
					ui.content.appendChild(empty);
				} else {
					var masterLabel = document.createElement('label');
					masterLabel.className = 'wp-quick-install-master';
					var master = document.createElement('input');
					master.type = 'checkbox';
					master.className = 'wp-quick-install-switch';
					master.checked = true;
					var masterText = document.createElement('span');
					masterText.textContent = WPQuickInstall.activateAll;
					masterLabel.append(master, masterText);
					ui.content.appendChild(masterLabel);
					var list = document.createElement('ul');
					list.className = 'wp-quick-install-activation-list';
					plugins.forEach(function (plugin) {
						var item = document.createElement('li');
						var label = document.createElement('label');
						var checkbox = document.createElement('input');
						checkbox.type = 'checkbox';
						checkbox.className = 'wp-quick-install-plugin-toggle wp-quick-install-switch';
						checkbox.value = plugin.file;
						checkbox.checked = true;
						var name = document.createElement('span');
						name.textContent = plugin.name;
						label.append(checkbox, name);
						item.appendChild(label);
						list.appendChild(item);
					});
					ui.content.appendChild(list);
					var toggles = Array.prototype.slice.call(list.querySelectorAll('.wp-quick-install-plugin-toggle'));
					function syncMaster() {
						var available = toggles.filter(function (toggle) { return !toggle.disabled; });
						var checked = available.filter(function (toggle) { return toggle.checked; }).length;
						master.checked = available.length > 0 && checked === available.length;
						master.indeterminate = checked > 0 && checked < available.length;
						master.disabled = available.length === 0;
					}
					toggles.forEach(function (toggle) { toggle.addEventListener('change', syncMaster); });
					master.addEventListener('change', function () {
						toggles.forEach(function (toggle) { if (!toggle.disabled) toggle.checked = master.checked; });
						master.indeterminate = false;
					});
					var activate = document.createElement('button');
					activate.type = 'button';
					activate.className = 'button button-primary wp-quick-install-activate';
					activate.textContent = WPQuickInstall.activateSelected;
					activate.addEventListener('click', function () {
						var selected = toggles.filter(function (toggle) { return toggle.checked && !toggle.disabled; }).map(function (toggle) { return toggle.value; });
						if (!selected.length) {
							ui.progress.textContent = WPQuickInstall.activationFailure;
							return;
						}
						activate.disabled = true;
						activate.textContent = WPQuickInstall.working;
						var data = new FormData();
						data.append('action', 'wp_quick_install_activate');
						data.append('nonce', WPQuickInstall.nonce);
						selected.forEach(function (plugin) { data.append('plugins[]', plugin); });
						request(data).then(function (response) {
							var failures = response.results.filter(function (result) { return !result.success; });
							ui.progress.textContent = failures.length ? WPQuickInstall.activationFailure : WPQuickInstall.finish;
							response.results.forEach(function (result) {
								var toggle = toggles.find(function (candidate) { return candidate.value === result.file; });
								if (toggle) {
									toggle.disabled = !!result.success;
									toggle.checked = !result.success;
									var item = toggle.closest('li');
									var previousStatus = item.querySelector('.wp-quick-install-activation-status');
									if (previousStatus) previousStatus.remove();
									var status = document.createElement('small');
									status.className = 'wp-quick-install-activation-status ' + (result.success ? 'is-success' : 'is-error');
									status.textContent = result.message;
									item.appendChild(status);
								}
							});
							if (!failures.length) activate.remove();
							else activate.disabled = false;
							syncMaster();
						}).catch(function (error) {
							ui.progress.textContent = error.message;
							activate.disabled = false;
							activate.textContent = WPQuickInstall.activateSelected;
						});
					});
					ui.content.appendChild(activate);
				}
				var close = document.createElement('button');
				close.type = 'button';
				close.className = 'button button-primary wp-quick-install-finish';
				close.textContent = WPQuickInstall.close;
				close.addEventListener('click', ui.close);
				ui.content.appendChild(close);
				close.focus();
			}

			form.addEventListener('submit', function (event) {
				if (!input.files || !input.files.length || Array.prototype.some.call(input.files, function (file) { return !/\.zip$/i.test(file.name); })) {
					event.preventDefault(); update([]); return;
				}
				event.preventDefault();
				var files = Array.prototype.slice.call(input.files);
				submit.disabled = true;
				form.setAttribute('aria-busy', 'true');
				var ui = createOverlay();
				ui.title.textContent = WPQuickInstall.installTitle;
				var plugins = [];
				var completed = 0;
				ui.progress.textContent = '0 / ' + files.length;
				var chain = Promise.resolve();
				files.forEach(function (file) {
					chain = chain.then(function () {
						var item = addStatusItem(ui, file);
						var data = new FormData();
						data.append('action', 'wp_quick_install_install');
						data.append('nonce', WPQuickInstall.nonce);
						data.append('archive', file, file.name);
						return request(data).then(function (response) {
							if (!response.result || !response.result.success) throw new Error(response.result && response.result.message ? response.result.message : WPQuickInstall.installFailure);
							item.textContent = file.name + ' — ' + WPQuickInstall.installSuccess;
							item.classList.add('is-success');
							plugins = plugins.concat(response.plugins || []);
						}).catch(function (error) {
							item.textContent = file.name + ' — ' + error.message;
							item.classList.add('is-error');
						}).then(function () {
							completed++;
							ui.progress.textContent = completed + ' / ' + files.length;
						});
					});
				});
				chain.then(function () {
					finish(ui, plugins);
					input.value = '';
					update([]);
				}).catch(function (error) {
					ui.progress.textContent = error.message || WPQuickInstall.installFailure;
					finish(ui, plugins);
				}).finally(function () { submit.disabled = false; form.removeAttribute('aria-busy'); });
			});
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initQuickInstall);
	else initQuickInstall();
}());
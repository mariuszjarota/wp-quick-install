(function () {
	'use strict';

	function text(key, fallback) {
		return window.WPQuickInstall && WPQuickInstall[key] ? WPQuickInstall[key] : fallback;
	}

	function element(tag, className, content) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (typeof content === 'string') node.textContent = content;
		return node;
	}

	function request(url, data, onUploadProgress, done) {
		var xhr = new XMLHttpRequest();
		var completed = false;
		function finish(error, response) {
			if (completed) return;
			completed = true;
			done(error, response);
		}
		xhr.open('POST', url, true);
		xhr.timeout = 300000;
		xhr.onload = function () {
			var response = null;
			try { response = xhr.responseText ? JSON.parse(xhr.responseText) : xhr.response; } catch (error) { response = null; }
			if (xhr.status >= 200 && xhr.status < 300 && response && response.success) {
				finish(null, response.data || {});
				return;
			}
			var message = response && response.data && response.data.message
				? response.data.message
				: text('requestFailed', 'The server could not complete the request.');
			finish(new Error(message));
		};
		xhr.onerror = function () { finish(new Error(text('networkError', 'A network error interrupted the request.'))); };
		xhr.onabort = function () { finish(new Error(text('networkError', 'The request was interrupted.'))); };
		xhr.ontimeout = function () { finish(new Error(text('timeoutError', 'The request timed out. Check the plugin list before retrying.'))); };
		if (xhr.upload && onUploadProgress) {
			xhr.upload.onprogress = function (event) {
				if (event.lengthComputable) onUploadProgress(Math.round((event.loaded / event.total) * 100));
			};
		}
		xhr.send(data);
		return xhr;
	}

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
					submit.textContent = text('choose', 'Choose a ZIP file');
					return;
				}
				var invalid = Array.prototype.filter.call(files, function (file) { return !/\.zip$/i.test(file.name); });
				if (invalid.length) {
					zone.classList.remove('has-file');
					zone.classList.add('is-invalid');
					filename.textContent = text('invalid', 'Please choose a valid .zip file.') + ' ' + invalid.map(function (file) { return file.name; }).join(', ');
					submit.disabled = true;
					submit.textContent = text('choose', 'Choose a ZIP file');
					return;
				}
				zone.classList.remove('is-invalid');
				zone.classList.add('has-file');
				filename.textContent = text('selectedMany', 'ZIP archives selected:') + ' ' + Array.prototype.map.call(files, function (file) { return file.name; }).join(', ');
				submit.disabled = false;
				submit.textContent = text('installMany', 'Install selected files') + (files.length > 1 ? ' (' + files.length + ')' : '');
			}

			input.addEventListener('change', function () { update(input.files); });
			['dragenter', 'dragover'].forEach(function (name) {
				zone.addEventListener(name, function (event) {
					event.preventDefault();
					event.stopPropagation();
					zone.classList.add('is-dragover');
				});
			});
			['dragleave', 'drop'].forEach(function (name) {
				zone.addEventListener(name, function (event) {
					event.preventDefault();
					event.stopPropagation();
					zone.classList.remove('is-dragover');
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
					filename.textContent = text('invalid', 'Please choose a valid .zip file.');
					submit.disabled = true;
				}
			});
			zone.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					input.click();
				}
			});

			form.addEventListener('submit', function (event) {
				if (!input.files || !input.files.length || Array.prototype.some.call(input.files, function (file) { return !/\.zip$/i.test(file.name); })) {
					event.preventDefault();
					update([]);
					return;
				}
				if (!window.WPQuickInstall || !WPQuickInstall.ajaxUrl || !WPQuickInstall.ajaxNonce || !window.XMLHttpRequest) return;
				event.preventDefault();
				startInstallation(form, input, submit);
			});
		});
	}

	function startInstallation(form, input, submit) {
		var files = Array.prototype.slice.call(input.files);
		if (!files.length) return;

		var previousFocus = document.activeElement;
		var wpWrap = document.getElementById('wpwrap');
		var previousInert = wpWrap ? wpWrap.inert : false;
		var previousOverflow = document.body.style.overflow;
		var pluginRows = [];
		var installedPluginCount = 0;
		var currentIndex = 0;
		var interrupted = false;
		var interruptedAfter = 0;
		var busy = true;

		var overlay = element('div', 'wpqi-overlay');
		overlay.setAttribute('role', 'presentation');
		var panel = element('section', 'wpqi-dialog');
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-modal', 'true');
		panel.setAttribute('aria-labelledby', 'wpqi-title');
		panel.setAttribute('tabindex', '-1');

		var heading = element('h2', 'wpqi-title', text('progressTitle', 'Installing packages'));
		heading.id = 'wpqi-title';
		var description = element('p', 'wpqi-description', text('progressDescription', 'Keep this window open while your files are installed.'));
		var spinner = element('span', 'wpqi-spinner');
		spinner.setAttribute('aria-hidden', 'true');
		var progress = element('progress', 'wpqi-progress');
		progress.max = files.length;
		progress.value = 0;
		progress.setAttribute('aria-label', text('progressLabel', 'Installation progress'));
		var progressText = element('p', 'wpqi-progress-text', text('preparing', 'Preparing installation…'));
		progressText.setAttribute('aria-live', 'polite');
		var list = element('ol', 'wpqi-file-list');
		var fileRows = files.map(function (file) {
			var item = element('li', 'wpqi-file-item is-pending');
			var name = element('span', 'wpqi-file-name', file.name);
			var status = element('span', 'wpqi-file-status', text('waiting', 'Waiting'));
			item.appendChild(name);
			item.appendChild(status);
			list.appendChild(item);
			return { item: item, status: status };
		});
		var footer = element('div', 'wpqi-footer');
		var masterWrap = element('label', 'wpqi-master');
		var master = element('input');
		master.type = 'checkbox';
		master.checked = true;
		masterWrap.appendChild(master);
		masterWrap.appendChild(element('span', '', text('activateAll', 'Activate all installed plugins')));
		masterWrap.hidden = true;
		var activationHint = element('p', 'wpqi-activation-hint', text('activationHint', 'Choose which newly installed plugins to activate.'));
		activationHint.hidden = true;
		var activationList = element('div', 'wpqi-activation-list');
		var activateButton = element('button', 'button button-primary wpqi-activate', text('activateSelected', 'Activate selected'));
		activateButton.type = 'button';
		var finishButton = element('button', 'button wpqi-finish', text('finish', 'Finish'));
		finishButton.type = 'button';
		activateButton.hidden = true;
		finishButton.hidden = true;
		footer.appendChild(masterWrap);
		footer.appendChild(activationHint);
		footer.appendChild(activationList);
		footer.appendChild(activateButton);
		footer.appendChild(finishButton);
		panel.appendChild(spinner);
		panel.appendChild(heading);
		panel.appendChild(description);
		panel.appendChild(progress);
		panel.appendChild(progressText);
		panel.appendChild(list);
		panel.appendChild(footer);
		overlay.appendChild(panel);
		document.body.appendChild(overlay);
		document.body.style.overflow = 'hidden';
		if (wpWrap) wpWrap.inert = true;
		submit.disabled = true;
		panel.focus();

		function updateOverall(percent) {
			progress.value = Math.min(files.length, currentIndex + ((percent / 100) * 0.9));
			progressText.textContent = text('progressCount', 'Package {current} of {total}')
				.replace('{current}', String(Math.min(files.length, currentIndex + 1)))
				.replace('{total}', String(files.length));
		}

		function setRowStatus(row, status, state) {
			row.className = 'wpqi-file-item is-' + state;
			row.status.setAttribute('role', 'status');
			row.status.setAttribute('aria-live', 'polite');
			row.status.setAttribute('aria-atomic', 'true');
			row.status.textContent = status;
		}

		function restore() {
			if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
			document.body.style.overflow = previousOverflow;
			if (wpWrap) wpWrap.inert = previousInert;
			submit.disabled = false;
			if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
		}

		function syncMaster() {
			var selected = pluginRows.filter(function (row) { return row.checkbox.checked && !row.checkbox.disabled; }).length;
			var available = pluginRows.filter(function (row) { return !row.checkbox.disabled; }).length;
			master.disabled = busy || available === 0;
			master.checked = available > 0 && selected === available;
			master.indeterminate = selected > 0 && selected < available;
			activateButton.disabled = selected === 0 || busy;
			activateButton.textContent = text('activateSelected', 'Activate selected') + (selected ? ' (' + selected + ')' : '');
		}

		function closeDialog() {
			if (busy) return;
			restore();
		}

		master.addEventListener('change', function () {
			pluginRows.forEach(function (row) {
				if (!row.checkbox.disabled) row.checkbox.checked = master.checked;
			});
			syncMaster();
		});

		activateButton.addEventListener('click', function () {
			var selected = pluginRows.filter(function (row) { return row.checkbox.checked && !row.checkbox.disabled; });
			if (!selected.length || busy) return;
			busy = true;
			activateButton.disabled = true;
			finishButton.disabled = true;
			master.disabled = true;
			pluginRows.forEach(function (row) { row.checkbox.disabled = true; });
			progressText.textContent = text('activating', 'Activating selected plugins…');
			spinner.hidden = false;

			var data = new FormData();
			data.append('action', 'wp_quick_install_activate');
			data.append('nonce', WPQuickInstall.ajaxNonce);
			selected.forEach(function (row) { data.append('plugin_files[]', row.pluginFile); });

			request(WPQuickInstall.ajaxUrl, data, null, function (error, response) {
				busy = false;
				spinner.hidden = true;
				master.disabled = false;
				finishButton.disabled = false;
				if (error || !response || !Array.isArray(response.results)) {
					progressText.textContent = error ? error.message : text('requestFailed', 'The server could not complete the request.');
					pluginRows.forEach(function (row) { if (selected.indexOf(row) !== -1) row.checkbox.disabled = false; });
					syncMaster();
					return;
				}
				response.results.forEach(function (result) {
					var row = pluginRows.find(function (item) { return item.pluginFile === result.plugin_file; });
					if (!row) return;
					if (result.success) {
						setRowStatus(row.item, result.message || text('activated', 'Activated'), 'success');
						row.checkbox.checked = false;
						row.checkbox.disabled = true;
					} else {
						setRowStatus(row.item, result.message || text('activationFailed', 'Activation failed'), 'error');
						row.checkbox.disabled = false;
					}
				});
				progressText.textContent = text('activationFinished', 'Activation step completed. Review any errors and retry if needed.');
				pluginRows.forEach(function (row) { if (!row.checkbox.disabled) row.checkbox.disabled = false; });
				syncMaster();
			});
		});

		finishButton.addEventListener('click', closeDialog);
		overlay.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && busy) {
				event.preventDefault();
				event.stopPropagation();
				return;
			}
			if (event.key === 'Escape') {
				event.preventDefault();
				closeDialog();
				return;
			}
			if (event.key !== 'Tab') return;
			var focusable = Array.prototype.slice.call(overlay.querySelectorAll('button:not([disabled]), input:not([disabled])')).filter(function (node) { return !node.hidden && !node.closest('[hidden]'); });
			if (!focusable.length) {
				event.preventDefault();
				panel.focus();
				return;
			}
			var first = focusable[0];
			var last = focusable[focusable.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		});

		function finishInstallPhase() {
			buildActivationControls();
			busy = false;
			spinner.hidden = true;
			progress.value = interrupted ? interruptedAfter : files.length;
			progressText.textContent = interrupted
				? text('batchInterrupted', 'Installation stopped after a request error. Some files were not attempted.')
				: text('installFinished', 'Installation phase completed.');
			heading.textContent = text('installCompleteTitle', 'Installation complete');
			description.textContent = installedPluginCount > 0 && !WPQuickInstall.canActivate
				? text('activationUnavailable', 'Plugins were installed, but your account cannot activate plugins.')
				: (installedPluginCount === 0 ? text('noPluginsToActivate', 'No plugins were installed in this batch.') : text('activationDescription', 'Review the installed plugins and choose which ones to activate.'));
			masterWrap.hidden = pluginRows.length === 0;
			activationHint.hidden = pluginRows.length === 0;
			activateButton.hidden = pluginRows.length === 0;
			finishButton.hidden = false;
			syncMaster();
			finishButton.focus();
		}

		function installNext() {
			if (currentIndex >= files.length) {
				finishInstallPhase();
				return;
			}
			var file = files[currentIndex];
			var row = fileRows[currentIndex];
			setRowStatus(row, text('uploading', 'Uploading…'), 'running');
			updateOverall(0);

			var data = new FormData();
			data.append('action', 'wp_quick_install_install');
			data.append('nonce', WPQuickInstall.ajaxNonce);
			data.append('archive', file, file.name);

			request(WPQuickInstall.ajaxUrl, data, function (percent) {
				setRowStatus(row, percent >= 100 ? text('installing', 'Installing…') : text('uploadPercent', 'Uploading: {percent}%').replace('{percent}', String(percent)), 'running');
				updateOverall(percent);
			}, function (error, response) {
				var result = response && response.result ? response.result : null;
				if (error || !result) {
					var message = error ? error.message : text('requestFailed', 'The server could not complete the request.');
					setRowStatus(row, message, 'error');
					interrupted = true;
					interruptedAfter = currentIndex + 1;
					currentIndex += 1;
					while (currentIndex < files.length) {
						setRowStatus(fileRows[currentIndex], text('notAttempted', 'Not attempted because the previous request did not complete.'), 'error');
						currentIndex += 1;
					}
					finishInstallPhase();
					return;
				}
				if (!result.success) {
					setRowStatus(row, result.message || text('requestFailed', 'The server could not complete the request.'), 'error');
				} else {
					var label = result.type === 'theme' ? text('themeInstalled', 'Theme installed') : text('pluginInstalled', 'Plugin installed');
					setRowStatus(row, result.message || label, 'success');
					if (result.type === 'plugin') installedPluginCount += 1;
					if (result.type === 'plugin' && result.plugin_file && WPQuickInstall.canActivate) {
						var alreadyListed = pluginRows.some(function (pluginRow) { return pluginRow.pluginFile === result.plugin_file; });
						if (!alreadyListed) {
							pluginRows.push({ pluginFile: result.plugin_file, name: result.plugin_name || file.name, item: item, status: status, checkbox: null });
						}
					}
				}
				currentIndex += 1;
				updateOverall(0);
				window.setTimeout(installNext, 120);
			});
		}

		function buildActivationControls() {
			pluginRows.forEach(function (row) {
				var label = element('label', 'wpqi-plugin-choice');
				var checkbox = element('input');
				checkbox.type = 'checkbox';
				checkbox.checked = true;
				checkbox.addEventListener('change', syncMaster);
				row.checkbox = checkbox;
				label.appendChild(checkbox);
				label.appendChild(element('span', 'wpqi-plugin-choice-name', row.name));
				activationList.appendChild(label);
			});
			pluginRows.forEach(function (row) {
				row.checkbox.disabled = false;
			});
			syncMaster();
		}


		installNext();
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initQuickInstall);
	else initQuickInstall();
}());

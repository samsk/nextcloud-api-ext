/**
 * Admin interface JavaScript for Nextcloud API Extension
 */
(function() {
	'use strict';

	// Initialize when DOM is ready
	document.addEventListener('DOMContentLoaded', function() {
		initAdminInterface();
	});

	function initAdminInterface() {
		loadConfiguration();
		loadStatistics();
		setupEventListeners();
	}

	function setupEventListeners() {
		// Form submission
		const form = document.getElementById('api-config-form');
		if (form) {
			form.addEventListener('submit', handleFormSubmit);
		}

		// Test API button
		const testButton = document.getElementById('test-api');
		if (testButton) {
			testButton.addEventListener('click', testApi);
		}
	}

	function loadConfiguration() {
		fetch(OC.generateUrl('/apps/nextcloud-api-ext/admin/config'))
			.then(response => response.json())
			.then(data => {
				if (data.error) {
					showError('Failed to load configuration: ' + data.error);
					return;
				}
				populateForm(data);
				updateApiStatus(data.api_enabled === 'true');
			})
			.catch(error => {
				console.error('Error loading configuration:', error);
				showError('Failed to load configuration');
			});
	}

	function loadStatistics() {
		fetch(OC.generateUrl('/apps/nextcloud-api-ext/admin/stats'))
			.then(response => response.json())
			.then(data => {
				if (data.error) {
					console.error('Failed to load statistics:', data.error);
					return;
				}
				updateStatistics(data);
			})
			.catch(error => {
				console.error('Error loading statistics:', error);
			});
	}

	function populateForm(config) {
		// Set checkbox values
		document.getElementById('api-enabled').checked = config.api_enabled === 'true';
		document.getElementById('audit-logging').checked = config.audit_logging === 'true';
		document.getElementById('phone-search-enabled').checked = config.phone_search_enabled === 'true';

		// Set text input values
		document.getElementById('allowed-users').value = config.allowed_users || '';
		document.getElementById('allowed-groups').value = config.allowed_groups || '';
		document.getElementById('rate-limit').value = config.rate_limit || '100';
		document.getElementById('rate-limit-window').value = config.rate_limit_window || '3600';
		document.getElementById('restricted-fields').value = config.restricted_fields || '';
		document.getElementById('api-keys').value = config.api_keys || '';
	}

	function updateApiStatus(enabled) {
		const indicator = document.getElementById('api-status-indicator');
		if (!indicator) return;

		indicator.innerHTML = '';
		const status = document.createElement('span');
		status.className = enabled ? 'status-enabled' : 'status-disabled';
		status.textContent = enabled ? 'Enabled' : 'Disabled';
		indicator.appendChild(status);
	}

	function updateStatistics(stats) {
		document.getElementById('total-users').textContent = stats.total_users || 0;
		document.getElementById('api-enabled-status').textContent = stats.api_enabled ? 'Yes' : 'No';
		document.getElementById('current-rate-limit').textContent = stats.rate_limit || 0;
		document.getElementById('allowed-groups-count').textContent = stats.allowed_groups || 0;
	}

	function handleFormSubmit(event) {
		event.preventDefault();

		const formData = new FormData(event.target);
		const data = {};

		// Convert FormData to object
		for (const [key, value] of formData.entries()) {
			if (key === 'api_enabled' || key === 'audit_logging' || key === 'phone_search_enabled') {
				data[key] = value === 'true';
			} else {
				data[key] = value;
			}
		}

		// Handle checkboxes that might not be checked
		if (!formData.has('api_enabled')) data.api_enabled = false;
		if (!formData.has('audit_logging')) data.audit_logging = false;
		if (!formData.has('phone_search_enabled')) data.phone_search_enabled = false;

		saveConfiguration(data);
	}

	function saveConfiguration(data) {
		const saveButton = document.querySelector('#api-config-form button[type="submit"]');
		const originalText = saveButton.textContent;
		
		saveButton.disabled = true;
		saveButton.textContent = 'Saving...';

		fetch(OC.generateUrl('/apps/nextcloud-api-ext/admin/config'), {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify(data)
		})
		.then(response => response.json())
		.then(result => {
			if (result.error) {
				showError('Failed to save configuration: ' + result.error);
			} else {
				showSuccess('Configuration saved successfully');
				updateApiStatus(data.api_enabled);
			}
		})
		.catch(error => {
			console.error('Error saving configuration:', error);
			showError('Failed to save configuration');
		})
		.finally(() => {
			saveButton.disabled = false;
			saveButton.textContent = originalText;
		});
	}

	function testApi() {
		const testButton = document.getElementById('test-api');
		const originalText = testButton.textContent;
		
		testButton.disabled = true;
		testButton.textContent = 'Testing...';

		fetch(OC.generateUrl('/apps/nextcloud-api-ext/admin/test'))
			.then(response => response.json())
			.then(data => {
				if (data.error) {
					showError('API test failed: ' + data.error);
				} else {
					showSuccess('API test successful: ' + data.message);
				}
			})
			.catch(error => {
				console.error('Error testing API:', error);
				showError('API test failed');
			})
			.finally(() => {
				testButton.disabled = false;
				testButton.textContent = originalText;
			});
	}

	function showSuccess(message) {
		OC.Notification.showTemporary(message, { type: 'success' });
	}

	function showError(message) {
		OC.Notification.showTemporary(message, { type: 'error' });
	}

	// Export functions for potential external use
	window.NextcloudApiExtAdmin = {
		loadConfiguration,
		loadStatistics,
		testApi,
		saveConfiguration
	};

})();

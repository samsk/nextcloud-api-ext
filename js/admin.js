/**
 * Admin interface JavaScript for Nextcloud API Extension
 */

(function() {
	'use strict';

	// Initialize admin interface when DOM is ready
	document.addEventListener('DOMContentLoaded', function() {
		initAdminInterface();
	});

	function initAdminInterface() {
		// Load current configuration
		loadConfiguration();

		// Set up event listeners
		setupEventListeners();

		// Test API connection
		testApiConnection();
	}

	function setupEventListeners() {
		// Save configuration button
		const saveBtn = document.getElementById('save-config');
		if (saveBtn) {
			saveBtn.addEventListener('click', saveConfiguration);
		}

		// Test API button
		const testBtn = document.getElementById('test-api');
		if (testBtn) {
			testBtn.addEventListener('click', testApiConnection);
		}

		// Enable/disable API toggle
		const apiEnabledToggle = document.getElementById('api-enabled');
		if (apiEnabledToggle) {
			apiEnabledToggle.addEventListener('change', function() {
				updateApiStatus(this.checked);
			});
		}
	}

	function loadConfiguration() {
		fetch(OC.generateUrl('/apps/nextcloud-api-ext/admin/config'))
			.then(response => response.json())
			.then(data => {
				if (data.success) {
					populateForm(data.config);
				} else {
					showMessage('Failed to load configuration', 'error');
				}
			})
			.catch(error => {
				console.error('Error loading configuration:', error);
				showMessage('Error loading configuration', 'error');
			});
	}

	function populateForm(config) {
		// Populate form fields with current configuration
		const fields = [
			'api-enabled',
			'allowed-users',
			'allowed-groups',
			'rate-limit',
			'rate-limit-window',
			'restricted-fields',
			'api-keys'
		];

		fields.forEach(fieldId => {
			const element = document.getElementById(fieldId);
			if (element && config[fieldId] !== undefined) {
				if (element.type === 'checkbox') {
					element.checked = config[fieldId] === 'true';
				} else {
					element.value = config[fieldId] || '';
				}
			}
		});

		updateApiStatus(config['api-enabled'] === 'true');
	}

	function saveConfiguration() {
		const formData = collectFormData();
		
		// Show loading state
		const saveBtn = document.getElementById('save-config');
		const originalText = saveBtn.textContent;
		saveBtn.textContent = 'Saving...';
		saveBtn.disabled = true;

		fetch(OC.generateUrl('/apps/nextcloud-api-ext/admin/config'), {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'requesttoken': OC.requestToken
			},
			body: JSON.stringify(formData)
		})
		.then(response => response.json())
		.then(data => {
			if (data.success) {
				showMessage('Configuration saved successfully', 'success');
			} else {
				showMessage('Failed to save configuration: ' + (data.error || 'Unknown error'), 'error');
			}
		})
		.catch(error => {
			console.error('Error saving configuration:', error);
			showMessage('Error saving configuration', 'error');
		})
		.finally(() => {
			// Restore button state
			saveBtn.textContent = originalText;
			saveBtn.disabled = false;
		});
	}

	function collectFormData() {
		const formData = {};
		
		// Collect all form fields
		const fields = [
			'api-enabled',
			'allowed-users',
			'allowed-groups',
			'rate-limit',
			'rate-limit-window',
			'restricted-fields',
			'api-keys'
		];

		fields.forEach(fieldId => {
			const element = document.getElementById(fieldId);
			if (element) {
				if (element.type === 'checkbox') {
					formData[fieldId] = element.checked ? 'true' : 'false';
				} else {
					formData[fieldId] = element.value;
				}
			}
		});

		return formData;
	}

	function testApiConnection() {
		const testBtn = document.getElementById('test-api');
		const originalText = testBtn.textContent;
		testBtn.textContent = 'Testing...';
		testBtn.disabled = true;

		// Test the search API endpoint
		fetch(OC.generateUrl('/apps/nextcloud-api-ext/api/v1/users/fields'))
			.then(response => {
				if (response.ok) {
					return response.json();
				} else {
					throw new Error('API returned status: ' + response.status);
				}
			})
			.then(data => {
				showMessage('API connection successful! Available fields: ' + data.fields.length, 'success');
			})
			.catch(error => {
				console.error('API test failed:', error);
				showMessage('API connection failed: ' + error.message, 'error');
			})
			.finally(() => {
				testBtn.textContent = originalText;
				testBtn.disabled = false;
			});
	}

	function updateApiStatus(enabled) {
		const statusElement = document.getElementById('api-status');
		if (statusElement) {
			statusElement.textContent = enabled ? 'Enabled' : 'Disabled';
			statusElement.className = enabled ? 'status success' : 'status error';
		}
	}

	function showMessage(message, type) {
		// Remove existing messages
		const existingMessages = document.querySelectorAll('.message');
		existingMessages.forEach(msg => msg.remove());

		// Create new message
		const messageDiv = document.createElement('div');
		messageDiv.className = `message ${type}`;
		messageDiv.textContent = message;

		// Insert at the top of the admin container
		const adminContainer = document.querySelector('.api-ext-admin');
		if (adminContainer) {
			adminContainer.insertBefore(messageDiv, adminContainer.firstChild);

			// Auto-remove after 5 seconds
			setTimeout(() => {
				if (messageDiv.parentNode) {
					messageDiv.remove();
				}
			}, 5000);
		}
	}

	// Export functions for global access if needed
	window.NextcloudApiExtAdmin = {
		loadConfiguration,
		saveConfiguration,
		testApiConnection,
		showMessage
	};

})();

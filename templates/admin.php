<?php
script('nextcloud-api-ext', 'admin');
style('nextcloud-api-ext', 'admin');
?>

<div class="api-ext-admin section">
	<h2><?php p($l->t('Nextcloud API Extension')); ?></h2>
	
	<div class="api-info">
		<h3><?php p($l->t('API Status')); ?></h3>
		<div id="api-status" class="status"><?php p($l->t('Loading...')); ?></div>
	</div>

	<div class="form-group">
		<label for="api-enabled">
			<input type="checkbox" id="api-enabled" name="api-enabled">
			<?php p($l->t('Enable API')); ?>
		</label>
		<p class="description"><?php p($l->t('Enable or disable the user search API')); ?></p>
	</div>

	<div class="form-group">
		<label for="allowed-users"><?php p($l->t('Allowed Users')); ?></label>
		<input type="text" id="allowed-users" name="allowed-users" placeholder="user1,user2,user3">
		<p class="description"><?php p($l->t('Comma-separated list of users allowed to use the API (leave empty for admin only)')); ?></p>
	</div>

	<div class="form-group">
		<label for="allowed-groups"><?php p($l->t('Allowed Groups')); ?></label>
		<input type="text" id="allowed-groups" name="allowed-groups" placeholder="group1,group2,group3">
		<p class="description"><?php p($l->t('Comma-separated list of groups allowed to use the API')); ?></p>
	</div>

	<div class="form-group">
		<label for="rate-limit"><?php p($l->t('Rate Limit')); ?></label>
		<input type="number" id="rate-limit" name="rate-limit" min="1" max="10000" value="100">
		<p class="description"><?php p($l->t('Maximum number of API requests per time window')); ?></p>
	</div>

	<div class="form-group">
		<label for="rate-limit-window"><?php p($l->t('Rate Limit Window (seconds)')); ?></label>
		<input type="number" id="rate-limit-window" name="rate-limit-window" min="60" max="86400" value="3600">
		<p class="description"><?php p($l->t('Time window for rate limiting in seconds')); ?></p>
	</div>

	<div class="form-group">
		<label for="restricted-fields"><?php p($l->t('Restricted Fields')); ?></label>
		<input type="text" id="restricted-fields" name="restricted-fields" placeholder="phone,email">
		<p class="description"><?php p($l->t('Comma-separated list of fields to restrict for non-admin users')); ?></p>
	</div>

	<div class="form-group">
		<label for="api-keys"><?php p($l->t('API Keys')); ?></label>
		<textarea id="api-keys" name="api-keys" rows="3" placeholder="key1,key2,key3"></textarea>
		<p class="description"><?php p($l->t('Comma-separated list of API keys for programmatic access')); ?></p>
	</div>

	<div class="form-group">
		<button type="button" id="save-config" class="btn btn-primary"><?php p($l->t('Save Configuration')); ?></button>
		<button type="button" id="test-api" class="btn btn-secondary"><?php p($l->t('Test API')); ?></button>
	</div>

	<div class="api-info">
		<h3><?php p($l->t('API Documentation')); ?></h3>
		<div class="doc-section">
			<h4><?php p($l->t('Search Users')); ?></h4>
			<code>GET /apps/nextcloud-api-ext/api/v1/users/search</code>
			<p><?php p($l->t('Search users with various filters and parameters')); ?></p>
			
			<h5><?php p($l->t('Parameters')); ?></h5>
			<ul>
				<li><strong>query</strong>: <?php p($l->t('Search term for user fields')); ?></li>
				<li><strong>phone</strong>: <?php p($l->t('Search by phone number')); ?></li>
				<li><strong>groups</strong>: <?php p($l->t('Filter by user groups')); ?></li>
				<li><strong>enabled</strong>: <?php p($l->t('Filter by account status')); ?></li>
				<li><strong>limit</strong>: <?php p($l->t('Number of results per page (max 100)')); ?></li>
				<li><strong>offset</strong>: <?php p($l->t('Pagination offset')); ?></li>
			</ul>
		</div>

		<div class="doc-section">
			<h4><?php p($l->t('Count Users')); ?></h4>
			<code>GET /apps/nextcloud-api-ext/api/v1/users/count</code>
			<p><?php p($l->t('Get count of users matching search criteria')); ?></p>
		</div>

		<div class="doc-section">
			<h4><?php p($l->t('Get Fields')); ?></h4>
			<code>GET /apps/nextcloud-api-ext/api/v1/users/fields</code>
			<p><?php p($l->t('Get available searchable fields')); ?></p>
		</div>
	</div>
</div>

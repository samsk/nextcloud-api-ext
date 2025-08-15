<?php

declare(strict_types=1);

return [
	'routes' => [
		[
			'name' => 'SearchApi#search',
			'url' => '/api/v1/users/search',
			'verb' => 'GET',
		],
		[
			'name' => 'SearchApi#count',
			'url' => '/api/v1/users/count',
			'verb' => 'GET',
		],
		[
			'name' => 'SearchApi#getFields',
			'url' => '/api/v1/users/fields',
			'verb' => 'GET',
		],
	],
];
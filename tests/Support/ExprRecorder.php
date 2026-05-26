<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Support;

use OCP\DB\QueryBuilder\IExpressionBuilder;

/**
 * Records expression builder calls for assertions.
 */
class ExprRecorder implements IExpressionBuilder {
	/** @var list<string> */
	public array $likeFields = [];

	/** @var list<array{field: string, values: mixed}> */
	public array $inCalls = [];

	/** @var list<array{field: string, value: mixed}> */
	public array $eqCalls = [];

	public int $orXCount = 0;

	public int $andXCount = 0;

	public function like(string $field, $param) {
		$this->likeFields[] = $field;
		return 'like:' . $field;
	}

	public function eq(string $field, $param) {
		$this->eqCalls[] = ['field' => $field, 'value' => $param];
		return 'eq:' . $field;
	}

	public function orX(...$args) {
		$this->orXCount++;
		return 'orX';
	}

	public function andX(...$args) {
		$this->andXCount++;
		return 'andX';
	}

	public function literal(string $value) {
		return 'literal:' . $value;
	}

	public function in(string $field, $values) {
		$this->inCalls[] = ['field' => $field, 'values' => $values];
		return 'in:' . $field;
	}
}

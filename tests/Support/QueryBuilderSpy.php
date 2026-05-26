<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Support;

use OCP\DB\QueryBuilder\IFunctionBuilder;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * Spy query builder for filter tests.
 */
class QueryBuilderSpy implements IQueryBuilder {
	public ExprRecorder $expr;

	/** @var list<array{table: string, alias: string}> */
	public array $fromCalls = [];

	/** @var list<array{table: string, alias: string, inner: bool}> */
	public array $groupJoinCalls = [];

	public int $andWhereCount = 0;

	/** @var list<array{field: string, order: string}> */
	public array $orderByCalls = [];

	public ?int $maxResults = null;

	public ?int $firstResult = null;

	public function __construct() {
		$this->expr = new ExprRecorder();
	}

	public function select(...$args): IQueryBuilder {
		return $this;
	}

	public function selectAlias($select, string $alias): IQueryBuilder {
		return $this;
	}

	public function addSelect($args): IQueryBuilder {
		return $this;
	}

	public function from(string $from, ?string $alias = null): IQueryBuilder {
		$this->fromCalls[] = ['table' => $from, 'alias' => $alias ?? ''];
		return $this;
	}

	public function where($predicate): IQueryBuilder {
		return $this;
	}

	public function leftJoin(string $from, string $join, string $alias, string $condition): IQueryBuilder {
		if ($join === 'group_user') {
			$this->groupJoinCalls[] = ['table' => $join, 'alias' => $alias, 'inner' => false];
		}
		return $this;
	}

	public function innerJoin(string $from, string $join, string $alias, string $condition): IQueryBuilder {
		if ($join === 'group_user') {
			$this->groupJoinCalls[] = ['table' => $join, 'alias' => $alias, 'inner' => true];
		}
		return $this;
	}

	public function andWhere($where): IQueryBuilder {
		$this->andWhereCount++;
		return $this;
	}

	public function orderBy(string $field, string $order = 'ASC'): IQueryBuilder {
		$this->orderByCalls[] = ['field' => $field, 'order' => $order];
		return $this;
	}

	public function setMaxResults(int $maxResults): IQueryBuilder {
		$this->maxResults = $maxResults;
		return $this;
	}

	public function setFirstResult(int $firstResult): IQueryBuilder {
		$this->firstResult = $firstResult;
		return $this;
	}

	public function createNamedParameter($value, int $type = 2, ?string $placeholder = null) {
		return $value;
	}

	public function createFunction(string $function): string {
		return $function;
	}

	public function expr(): ExprRecorder {
		return $this->expr;
	}

	public function func(): IFunctionBuilder {
		return new class implements IFunctionBuilder {
			public function count(string $field) {
				return 'count';
			}
			public function countDistinct(string $field) {
				return 'countDistinct';
			}
		};
	}

	public function getSQL(): string {
		return '';
	}

	public function executeQuery() {
		return null;
	}
}

<?php

declare(strict_types=1);

namespace OCP {
	interface IDBConnection {
		public function getQueryBuilder(): DB\QueryBuilder\IQueryBuilder;
		public function escapeLikeParameter(string $param): string;
	}
	interface ICacheFactory {
		public function createDistributed(string $prefix): ICache;
	}
	interface ICache {
		public function get(string $key);
		public function set(string $key, $value, int $ttl = 0): bool;
	}
}

namespace OCP\DB\QueryBuilder {
	interface IQueryBuilder {
		public const PARAM_STR_ARRAY = 102;
		public function select(...$args): IQueryBuilder;
		public function selectAlias($select, string $alias): IQueryBuilder;
		public function addSelect($args): IQueryBuilder;
		public function from(string $from, ?string $alias = null): IQueryBuilder;
		public function where($predicate): IQueryBuilder;
		public function leftJoin(string $from, string $join, string $alias, string $condition): IQueryBuilder;
		public function innerJoin(string $from, string $join, string $alias, string $condition): IQueryBuilder;
		public function andWhere($where): IQueryBuilder;
		public function orderBy(string $field, string $order = 'ASC'): IQueryBuilder;
		public function setMaxResults(int $maxResults): IQueryBuilder;
		public function setFirstResult(int $firstResult): IQueryBuilder;
		public function createNamedParameter($value, int $type = 2, ?string $placeholder = null);
		public function createFunction(string $function): string;
		public function expr(): IExpressionBuilder;
		public function func(): IFunctionBuilder;
		public function getSQL(): string;
		public function executeQuery();
	}
	interface IExpressionBuilder {
		public function like(string $field, $param);
		public function eq(string $field, $param);
		public function orX(...$args);
		public function in(string $field, $values);
	}
	interface IFunctionBuilder {
		public function count(string $field);
		public function countDistinct(string $field);
	}
}

namespace OCP {
	interface IRequest {
		public function getParam(string $key, $default = null);
	}
	interface IUser {
		public function getUID(): string;
	}
	interface IUserSession {
		public function getUser(): ?IUser;
	}
	interface IGroupManager {
		public function isAdmin(string $userId): bool;
		public function isInGroup(string $userId, string $groupId): bool;
	}
}

namespace OCP\AppFramework\Http {
	class DataResponse {
		public function __construct(
			private mixed $data,
			private int $status = 200
		) {
		}

		public function getData(): mixed {
			return $this->data;
		}

		public function getStatus(): int {
			return $this->status;
		}
	}
}

namespace OCP\AppFramework {
	class Http {
		public const STATUS_OK = 200;
		public const STATUS_FORBIDDEN = 403;
		public const STATUS_INTERNAL_SERVER_ERROR = 500;
	}

	class ApiController {
		protected \OCP\IRequest $request;

		public function __construct(string $appName, \OCP\IRequest $request) {
			$this->request = $request;
		}
	}
}

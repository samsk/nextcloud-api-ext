<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Integration;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCP\Accounts\IAccountManager;
use OCP\ICacheFactory;
use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

abstract class IntegrationTestCase extends TestCase {
	protected IDBConnection $db;
	protected UserSearchService $searchService;
	protected IUserManager $userManager;
	protected IAccountManager $accountManager;
	protected IGroupManager $groupManager;
	protected string $testUid;

	protected function setUp(): void {
		parent::setUp();

		if (defined('INTEGRATION_SKIP')) {
			$this->markTestSkipped('Nextcloud runtime not available (set NC_ROOT / run in nextcloud container)');
		}

		$this->db = \OC::$server->get(IDBConnection::class);
		$this->userManager = \OC::$server->get(IUserManager::class);
		$this->accountManager = \OC::$server->get(IAccountManager::class);
		$this->groupManager = \OC::$server->get(IGroupManager::class);

		$mapper = new UserSearchMapper($this->db);
		$this->searchService = new UserSearchService(
			$this->db,
			\OC::$server->get(ICacheFactory::class),
			\OC::$server->get(LoggerInterface::class),
			$mapper
		);

		$this->testUid = 'nc_apiext_' . bin2hex(random_bytes(4));
		$this->clearSearchCache();
	}

	protected function tearDown(): void {
		if (!defined('INTEGRATION_SKIP') && isset($this->testUid)) {
			$this->deleteTestUser($this->testUid);
		}
		parent::tearDown();
	}

	/**
	 * Create user via Nextcloud APIs with profile and groups.
	 *
	 * @param array<string, string> $profile property name => value
	 * @param list<string> $groups
	 */
	protected function seedTestUser(
		string $uid,
		string $displayName,
		array $profile = [],
		array $groups = []
	): IUser {
		if (!$this->userManager->userExists($uid)) {
			$this->userManager->createUser($uid, 'IntegrationTest1!');
		}

		$user = $this->userManager->get($uid);
		$this->assertInstanceOf(IUser::class, $user);
		$user->setDisplayName($displayName);

		$account = $this->accountManager->getAccount($user);
		$profileEnabled = null;
		foreach ($profile as $name => $value) {
			if ($name === 'profile_enabled') {
				$profileEnabled = (string) $value;
				continue;
			}
			$account->setProperty($name, (string) $value, IAccountManager::SCOPE_LOCAL, '0');
		}
		$this->accountManager->updateAccount($account);

		if ($profileEnabled !== null) {
			$user->setEnabled($profileEnabled !== '0');
			$this->setAccountDataValue($uid, 'profile_enabled', $profileEnabled);
		}

		foreach ($groups as $gid) {
			if (!$this->groupManager->groupExists($gid)) {
				$this->groupManager->createGroup($gid);
			}
			$this->groupManager->get($gid)?->addUser($user);
		}

		$this->clearSearchCache();

		return $user;
	}

	protected function deleteTestUser(string $uid): void {
		if ($this->userManager->userExists($uid)) {
			$this->userManager->get($uid)?->delete();
		}
	}

	protected function setAccountDataValue(string $uid, string $name, string $value): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete('accounts_data')
			->where($qb->expr()->eq('uid', $qb->createNamedParameter($uid)))
			->andWhere($qb->expr()->eq('name', $qb->createNamedParameter($name)))
			->executeStatement();

		$insert = $this->db->getQueryBuilder();
		$insert->insert('accounts_data')
			->values([
				'uid' => $insert->createNamedParameter($uid),
				'name' => $insert->createNamedParameter($name),
				'value' => $insert->createNamedParameter($value),
			])
			->executeStatement();
	}

	protected function clearSearchCache(): void {
		$cache = \OC::$server->get(ICacheFactory::class)->createDistributed('nextcloud_api_ext');
		if (method_exists($cache, 'clear')) {
			$cache->clear();
		}
	}
}

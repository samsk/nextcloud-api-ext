<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Integration\Service;

use OCA\NextcloudApiExt\Tests\Integration\IntegrationTestCase;

class UserSearchServiceIntegrationTest extends IntegrationTestCase {
	public function testSearchFindsUserByDisplayName(): void {
		$this->seedTestUser($this->testUid, 'Integration Alice', [
			'email' => 'alice@integration.test',
		]);

		$result = $this->searchService->searchUsers([
			'query' => 'Integration Alice',
			'limit' => 25,
			'offset' => 0,
		]);

		$uids = array_column($result['users'], 'uid');
		$this->assertContains($this->testUid, $uids);
	}

	public function testSearchFieldsLimitsToEmailOnly(): void {
		$this->seedTestUser($this->testUid, 'UniqueNick', [
			'email' => 'onlyemail@integration.test',
		]);

		$miss = $this->searchService->searchUsers([
			'query' => 'UniqueNick',
			'fields' => ['email'],
			'limit' => 25,
			'offset' => 0,
		]);
		$this->assertNotContains($this->testUid, array_column($miss['users'], 'uid'));

		$hit = $this->searchService->searchUsers([
			'query' => 'onlyemail@integration',
			'fields' => ['email'],
			'limit' => 25,
			'offset' => 0,
		]);
		$this->assertContains($this->testUid, array_column($hit['users'], 'uid'));
	}

	public function testSearchByGroupMembership(): void {
		$group = 'nc_apiext_test_grp';
		$this->seedTestUser($this->testUid, 'Group Member', [], [$group]);

		$result = $this->searchService->searchUsers([
			'groups' => [$group],
			'limit' => 25,
			'offset' => 0,
		]);

		$this->assertContains($this->testUid, array_column($result['users'], 'uid'));
	}

	public function testSearchReturnsGroupsInResponse(): void {
		$group = 'nc_apiext_test_grp2';
		$this->seedTestUser($this->testUid, 'Groups In Response', [], [$group]);

		$result = $this->searchService->searchUsers([
			'uid' => $this->testUid,
			'limit' => 25,
			'offset' => 0,
		]);

		$user = null;
		foreach ($result['users'] as $row) {
			if ($row['uid'] === $this->testUid) {
				$user = $row;
				break;
			}
		}

		$this->assertNotNull($user);
		$this->assertContains($group, $user['groups']);
	}

	public function testCountMatchesFilteredSearch(): void {
		$this->seedTestUser($this->testUid, 'Count Me', [
			'email' => 'countme@integration.test',
		]);

		$params = ['email' => 'countme@integration'];
		$count = $this->searchService->countUsers($params);
		$this->assertGreaterThanOrEqual(1, $count);

		$missCount = $this->searchService->countUsers(['email' => 'no-such-email@integration.test']);
		$this->assertSame(0, $missCount);
	}

	public function testEnabledFilterExcludesDisabledProfile(): void {
		$this->seedTestUser($this->testUid, 'Disabled User', [
			'profile_enabled' => '0',
		]);

		$result = $this->searchService->searchUsers([
			'enabled' => false,
			'uid' => $this->testUid,
			'limit' => 25,
			'offset' => 0,
		]);

		$this->assertContains($this->testUid, array_column($result['users'], 'uid'));
		$this->assertFalse($result['users'][0]['enabled']);

		$enabledOnly = $this->searchService->searchUsers([
			'enabled' => true,
			'uid' => $this->testUid,
			'limit' => 25,
			'offset' => 0,
		]);
		$this->assertSame([], $enabledOnly['users']);
	}
}

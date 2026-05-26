<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Service;

use OCA\NextcloudApiExt\Service\PermissionService;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class PermissionServiceTest extends TestCase {
	public function testCanSearchUsersDeniedForAnonymous(): void {
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn(null);

		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');

		$service = new PermissionService(
			$this->createMock(IGroupManager::class),
			$logger,
			$session
		);

		$this->assertFalse($service->canSearchUsers());
	}

	public function testCanSearchUsersDeniedForRegularUser(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');

		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		$groups = $this->createMock(IGroupManager::class);
		$groups->method('isAdmin')->with('alice')->willReturn(false);
		$groups->method('isInGroup')->with('alice', 'api-ext')->willReturn(false);

		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');

		$service = new PermissionService($groups, $logger, $session);

		$this->assertFalse($service->canSearchUsers());
	}

	public function testCanSearchUsersAllowedForAdmin(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('admin');

		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		$groups = $this->createMock(IGroupManager::class);
		$groups->method('isAdmin')->with('admin')->willReturn(true);

		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('info');

		$service = new PermissionService($groups, $logger, $session);

		$this->assertTrue($service->canSearchUsers());
	}

	public function testGetAllowedSearchFieldsEmptyForRegularUser(): void {
		$groups = $this->createMock(IGroupManager::class);
		$groups->method('isAdmin')->willReturn(false);
		$groups->method('isInGroup')->willReturn(false);

		$service = new PermissionService(
			$groups,
			$this->createMock(LoggerInterface::class),
			$this->createMock(IUserSession::class)
		);

		$this->assertSame([], $service->getAllowedSearchFields('alice'));
	}

	public function testGetAllowedSearchFieldsForApiExtMember(): void {
		$groups = $this->createMock(IGroupManager::class);
		$groups->method('isAdmin')->willReturn(false);
		$groups->method('isInGroup')->with('bob', 'api-ext')->willReturn(true);

		$service = new PermissionService(
			$groups,
			$this->createMock(LoggerInterface::class),
			$this->createMock(IUserSession::class)
		);

		$fields = $service->getAllowedSearchFields('bob');

		$this->assertContains('email', $fields);
		$this->assertContains('groups', $fields);
	}
}

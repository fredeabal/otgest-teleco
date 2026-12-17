<?php

namespace Tests\Unit;

use App\Libraries\UserAccountManager;
use CodeIgniter\Test\CIUnitTestCase;

final class UserAccountManagerTest extends CIUnitTestCase
{
    private string $tmpDir;
    private UserAccountManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir  = sys_get_temp_dir() . '/otgest_avatar_test_' . uniqid();
        mkdir($this->tmpDir, 0777, true);
        $this->manager = new UserAccountManager($this->tmpDir);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach (glob($this->tmpDir . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($this->tmpDir);
        }
        parent::tearDown();
    }

    private function fakeUser(int $id, bool $isSuperadmin): object
    {
        return new class ($id, $isSuperadmin) {
            public int $id;
            private bool $isSuperadmin;

            public function __construct(int $id, bool $isSuperadmin)
            {
                $this->id           = $id;
                $this->isSuperadmin = $isSuperadmin;
            }

            public function inGroup(string $group): bool
            {
                return $group === 'superadmin' && $this->isSuperadmin;
            }
        };
    }

    public function testSuperadminGuardAndAvailableGroups(): void
    {
        $super = $this->fakeUser(1, true);
        $admin = $this->fakeUser(2, false);
        $tech  = $this->fakeUser(3, false);

        $allGroups = [
            'superadmin' => ['title' => 'Superadmin'],
            'admin'      => ['title' => 'Admin'],
            'user'       => ['title' => 'Usuario'],
        ];

        $this->assertArrayHasKey('superadmin', $this->manager->availableGroupsFor($super, $allGroups));
        $this->assertArrayNotHasKey('superadmin', $this->manager->availableGroupsFor($admin, $allGroups));

        $this->assertFalse($this->manager->canManageTarget($admin, $super));
        $this->assertTrue($this->manager->canManageTarget($super, $super));
        $this->assertTrue($this->manager->canManageTarget($admin, $tech));

        $this->assertFalse($this->manager->canDeactivateTarget($admin, $admin));
        $this->assertTrue($this->manager->canDeactivateTarget($admin, $tech));
    }

    public function testSharedValidationRulesAndThemeNormalization(): void
    {
        $this->assertStringContainsString('is_unique[auth_identities.secret]', $this->manager->emailRule()['rules']);
        $this->assertStringContainsString('is_unique[auth_identities.secret,user_id,42]', $this->manager->emailRule(42)['rules']);
        $this->assertStringContainsString('regex_match', $this->manager->phoneRule()['rules']);

        $this->assertSame('dark', $this->manager->normalizeTheme('dark'));
        $this->assertSame('light', $this->manager->normalizeTheme('light'));
        $this->assertSame('system', $this->manager->normalizeTheme('invalid'));
        $this->assertSame('system', $this->manager->normalizeTheme(null));
    }

    public function testDeleteAvatarFileRemovesTargetSafely(): void
    {
        $file = $this->tmpDir . '/avatar_1.png';
        file_put_contents($file, 'fake-png');

        $this->assertTrue($this->manager->deleteAvatarFile('avatar_1.png'));
        $this->assertFileDoesNotExist($file);
        $this->assertFalse($this->manager->deleteAvatarFile('no_existe.png'));
        $this->assertFalse($this->manager->deleteAvatarFile(null));
    }
}

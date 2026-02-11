<?php

namespace App\Tests\Unit\Entity;

use App\Entity\RegisteredUser;
use PHPUnit\Framework\TestCase;

class RegisteredUserTest extends TestCase
{
    public function testGetUserIdentifierIsEmail(): void
    {
        $u = (new RegisteredUser())->setEmail('test@example.com');
        self::assertSame('test@example.com', $u->getUserIdentifier());
    }

    public function testGetRolesAlwaysContainsRoleUserAndIsUnique(): void
    {
        $u = new RegisteredUser();
        $u->setRoles(['ROLE_ADMIN', 'ROLE_USER', 'ROLE_ADMIN']);

        $roles = $u->getRoles();
        self::assertContains('ROLE_USER', $roles);
        self::assertContains('ROLE_ADMIN', $roles);
        self::assertSame($roles, array_values(array_unique($roles)));
    }
}


<?php

namespace App\Tests\Entity;

use App\Entity\Post;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testCredentialsAndIdentifier(): void
    {
        $user = new User();

        self::assertSame($user, $user->setEmail('user@example.com'));
        self::assertSame('user@example.com', $user->getEmail());
        self::assertSame('user@example.com', $user->getUserIdentifier());
        self::assertSame($user, $user->setPassword('hashed-password'));
        self::assertSame('hashed-password', $user->getPassword());
    }

    public function testRolesAlwaysIncludeRoleUserAndAreUnique(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_EDITOR', 'ROLE_EDITOR']);

        self::assertSame(['ROLE_EDITOR', 'ROLE_USER'], array_values($user->getRoles()));
    }

    public function testSerializeHashesPassword(): void
    {
        $user = (new User())->setPassword('sensitive-hash');

        $serialized = $user->__serialize();

        self::assertSame(hash('crc32c', 'sensitive-hash'), $serialized["\0" . User::class . "\0password"]);
        self::assertNotSame('sensitive-hash', $serialized["\0" . User::class . "\0password"]);
    }

    public function testPostRelationshipStaysInSync(): void
    {
        $user = new User();
        $post = new Post();

        self::assertSame($user, $user->addPost($post));
        self::assertSame($user, $post->getAuthor());
        self::assertTrue($user->getPosts()->contains($post));

        $user->addPost($post);
        self::assertCount(1, $user->getPosts());

        self::assertSame($user, $user->removePost($post));
        self::assertNull($post->getAuthor());
        self::assertFalse($user->getPosts()->contains($post));
    }
}

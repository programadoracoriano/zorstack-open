<?php

namespace App\Tests\Entity;

use App\Entity\AbstractEntity;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

class AbstractEntityTest extends TestCase
{
    public function testConstructorCreatesUuid(): void
    {
        $entity = new class () extends AbstractEntity {};

        self::assertInstanceOf(Uuid::class, $entity->getId());
    }

    public function testLifecycleCallbacksSetTimestamps(): void
    {
        $entity = new class () extends AbstractEntity {};

        $entity->setCreatedAt();
        $createdAt = $entity->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertInstanceOf(\DateTimeImmutable::class, $entity->getUpdatedAt());

        usleep(1000);
        $entity->setUpdatedAt();

        self::assertGreaterThanOrEqual($createdAt, $entity->getUpdatedAt());
    }
}

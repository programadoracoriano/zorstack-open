<?php

namespace App\Tests\Service;

use App\Entity\Course;
use App\Entity\Post;
use App\Repository\CourseRepository;
use App\Repository\PostRepository;
use App\Service\Admin\PostService;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class PostOrderingTest extends TestCase
{
    public function testMovesPostsWithinCourseAndNormalizesExistingPositions(): void
    {
        $course = new Course();
        $first = (new Post())->setCourse($course)->setPosition(-3);
        $second = (new Post())->setCourse($course)->setPosition(-3);
        $third = (new Post())->setCourse($course)->setPosition(null);
        $other = (new Post())->setCourse(new Course())->setPosition(7);
        $posts = [$first, $second, $third];
        $repository = $this->createMock(PostRepository::class);
        $repository->expects(self::exactly(4))
            ->method('findBy')
            ->with(['course' => $course], ['position' => 'ASC', 'id' => 'ASC'])
            ->willReturnCallback(static function () use (&$posts): array {
                return $posts;
            });
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::exactly(4))->method('lock')->with($course, LockMode::PESSIMISTIC_WRITE);
        $manager->expects(self::exactly(4))->method('wrapInTransaction')->willReturnCallback(static function (callable $action) use ($manager): mixed {
            return $action($manager);
        });
        $service = new PostService($manager, $this->createStub(ObjectMapperInterface::class), $this->createStub(CourseRepository::class), $repository);

        $service->movePost($second, 'up');
        self::assertSame([1, 0, 2], [$first->getPosition(), $second->getPosition(), $third->getPosition()]);
        $posts = [$second, $first, $third];
        $service->movePost($second, 'up');
        self::assertSame([0, 1, 2], [$second->getPosition(), $first->getPosition(), $third->getPosition()]);
        $service->movePost($second, 'down');
        self::assertSame([1, 0, 2], [$second->getPosition(), $first->getPosition(), $third->getPosition()]);
        $posts = [$first, $second, $third];
        $service->movePost($third, 'down');
        self::assertSame([0, 1, 2], [$first->getPosition(), $second->getPosition(), $third->getPosition()]);
        self::assertSame(7, $other->getPosition());
    }

    public function testRejectsInvalidDirections(): void
    {
        $service = new PostService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(ObjectMapperInterface::class),
            $this->createStub(CourseRepository::class),
            $this->createStub(PostRepository::class),
        );
        $this->expectException(\InvalidArgumentException::class);
        $service->movePost((new Post())->setCourse(new Course()), 'sideways');
    }

    public function testRejectsPostWithoutCourse(): void
    {
        $service = new PostService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(ObjectMapperInterface::class),
            $this->createStub(CourseRepository::class),
            $this->createStub(PostRepository::class),
        );
        $this->expectException(\InvalidArgumentException::class);
        $service->movePost(new Post(), 'up');
    }
}

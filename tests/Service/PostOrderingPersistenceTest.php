<?php

namespace App\Tests\Service;

use App\Entity\Course;
use App\Entity\Post;
use App\Enum\CourseLevelEnum;
use App\Repository\CourseRepository;
use App\Repository\PostRepository;
use App\Service\Admin\PostService;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Repository\DefaultRepositoryFactory;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class PostOrderingPersistenceTest extends KernelTestCase
{
    public function testMovesArePersistedWithinOneCourse(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required for the in-memory database test.');
        }

        self::bootKernel();
        $configuration = clone self::getContainer()->get('doctrine')->getManager()->getConfiguration();
        $configuration->setRepositoryFactory(new DefaultRepositoryFactory());
        $manager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $configuration);
        (new SchemaTool($manager))->createSchema([
            $manager->getClassMetadata(Course::class),
            $manager->getClassMetadata(Post::class),
        ]);
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($manager);
        $repository = new PostRepository($registry);
        $service = new PostService($manager, $this->createStub(ObjectMapperInterface::class), $this->createStub(CourseRepository::class), $repository);

        $course = (new Course())->setTitle('Course')->setSlug('course')->setLevel(CourseLevelEnum::BEGINNER);
        $otherCourse = (new Course())->setTitle('Other')->setSlug('other')->setLevel(CourseLevelEnum::BEGINNER);
        $first = (new Post())->setTitle('First')->setSlug('first')->setCourse($course)->setPosition(-1);
        $second = (new Post())->setTitle('Second')->setSlug('second')->setCourse($course)->setPosition(5);
        $third = (new Post())->setTitle('Third')->setSlug('third')->setCourse($course)->setPosition(5);
        $other = (new Post())->setTitle('Other')->setSlug('other-post')->setCourse($otherCourse)->setPosition(9);
        $standalone = (new Post())->setTitle('Standalone')->setSlug('standalone');
        foreach ([$course, $otherCourse, $first, $second, $third, $other, $standalone] as $entity) {
            $manager->persist($entity);
        }
        $manager->flush();
        $courseId = (string) $course->getId();
        $otherId = (string) $other->getId();
        $standaloneId = (string) $standalone->getId();

        $service->movePost($first, 'down');
        $manager->clear();
        $ordered = $repository->findBy(['course' => $courseId], ['position' => 'ASC', 'id' => 'ASC']);
        self::assertNotSame('First', $ordered[0]->getTitle());
        self::assertSame('First', $ordered[1]->getTitle());
        self::assertSame([0, 1, 2], array_map(static fn (Post $post) => $post->getPosition(), $ordered));
        self::assertSame(9, $repository->find($otherId)->getPosition());
        $listed = $repository->findBy(['id' => [$otherId, $standaloneId]], ['id' => 'DESC']);
        self::assertCount(2, $listed);
        self::assertEqualsCanonicalizing(['Other', 'Standalone'], array_map(static fn (Post $post) => $post->getTitle(), $listed));

        $service->movePost($ordered[1], 'up');
        $manager->clear();
        $ordered = $repository->findBy(['course' => $courseId], ['position' => 'ASC', 'id' => 'ASC']);
        self::assertSame('First', $ordered[0]->getTitle());
        self::assertSame([0, 1, 2], array_map(static fn (Post $post) => $post->getPosition(), $ordered));
    }
}

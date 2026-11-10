<?php

namespace App\Tests\Factory;

use App\Entity\User;
use App\Entity\Course;
use App\Entity\PostCategory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;

/**
 * @method static ContainerInterface getContainer()
 */
trait TestFactoryTrait
{
    protected function createTestUser(array $attributes = []): User
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = new User();
        $user->setEmail($attributes['email'] ?? 'test@example.com');
        $user->setPassword($attributes['password'] ?? 'password');
        $user->setRoles($attributes['roles'] ?? ['ROLE_USER']);
        $em->persist($user);
        $em->flush();
        return $user;
    }

    protected function createTestPostCategory(array $attributes = []): PostCategory
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $category = new PostCategory();
        $category->setName($attributes['name'] ?? 'Test Category');
        $category->setSlug($attributes['slug'] ?? 'test-category');
        $category->setParent($attributes['parent'] ?? null);
        $em->persist($category);
        $em->flush();
        return $category;
    }

    protected function createTestCourse(array $attributes = []): Course
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $course = new Course();
        $course->setTitle($attributes['title'] ?? 'Test Course');
        $course->setSlug($attributes['slug'] ?? 'test-course');
        $course->setCategory($attributes['category']);
        $course->setMetaTitle($attributes['metaTitle'] ?? 'Test Meta Title');
        $course->setMetaDescription($attributes['metaDescription'] ?? 'Test Meta Description');
        $em->persist($course);
        $em->flush();
        return $course;
    }


}

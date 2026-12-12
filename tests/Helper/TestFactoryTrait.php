<?php

namespace App\Tests\Helper;

use App\Entity\Course;
use App\Enum\CourseLevelEnum;
use App\Entity\Post;
use App\Entity\PostCategory;
use App\Entity\User;
use App\Entity\UserProfile;
use App\Entity\ImageGallery;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @require-extends KernelTestCase
 */
trait TestFactoryTrait
{
    protected function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    protected function objectMapperHandle(): ObjectMapperInterface
    {
        return self::getContainer()->get(ObjectMapperInterface::class);
    }
    protected function loginAsAdmin(): User
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);

        return $user;
    }
    protected function createTestUploadedImage(
        string $originalName = 'test-image.jpg',
        string $mimeType = 'image/jpeg'
    ): UploadedFile {
        $tempPath = tempnam(sys_get_temp_dir(), 'test_img_').'.jpg';
        $image = imagecreatetruecolor(10, 10);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));

        if (false === imagejpeg($image, $tempPath, 90)) {
            throw new \RuntimeException('Could not write test image to '.$tempPath);
        }

        return new UploadedFile(
            path: $tempPath,
            originalName: $originalName,
            mimeType: $mimeType,
            error: null,
            test: true
        );
    }

    protected function createTestImageGallery(?UploadedFile $file = null): ImageGallery
    {
        $em = $this->getEntityManager();
        $imageGallery = new ImageGallery();
        if ($file) {
            $imageGallery->setImageFile($file);
        }
        $em->persist($imageGallery);
        $em->flush();
        return $imageGallery;
    }

    protected function createTestUser(
        ?string $email = null,
        ?string $password = null,
        ?array $roles = null,
        ?bool $totpEnabled = false,
        ?string $totpSecret = null
    ): User {
        $em = $this->getEntityManager();
        $uid = bin2hex(random_bytes(4));
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail($email ?? 'test.'.$uid.'@example.com');
        $user->setPassword($hasher->hashPassword($user, $password ?? 'password'));
        $user->setRoles($roles ?? ['ROLE_USER']);
        $user->setTotpEnabled(in_array('ROLE_ADMIN', $roles ?? ['ROLE_USER'], true) && $totpEnabled);
        $user->setTotpSecret($totpSecret);
        $em->persist($user);
        $em->flush();
        return $user;
    }
    protected function createTestUserProfile(?string $firstName = null, ?string $lastName = null, ?User $user = null, ?string $username = null): UserProfile
    {
        $em = $this->getEntityManager();
        $profile = new UserProfile();
        $profile->setFirstName($firstName ?? 'Test');
        $profile->setLastName($lastName ?? 'User');
        $profile->setUser($user ?? $this->createTestUser());
        $profile->setUsername($username ?? 'testuser'.bin2hex(random_bytes(4)));
        $em->persist($profile);
        $em->flush();
        return $profile;
    }

    protected function createTestPostCategory(?string $name = null, ?string $slug = null, ?PostCategory $parent = null): PostCategory
    {
        $uid = bin2hex(random_bytes(4));
        $em = $this->getEntityManager();
        $category = new PostCategory();
        $category->setName($name ?? 'Test Category '.$uid);
        $category->setSlug($slug ?? 'test-category-'.$uid);
        $category->setParent($parent ?? null);
        $em->persist($category);
        $em->flush();
        return $category;
    }

    protected function createTestCourse(
        ?string $title = null,
        ?string $slug = null,
        ?PostCategory $category = null,
        ?CourseLevelEnum $level = null,
        ?bool $published = true,
        ?string $metaTitle = null,
        ?string $metaDescription = null,
        bool $flush = true,
    ): Course {
        $uid = bin2hex(random_bytes(4));
        $em = $this->getEntityManager();
        $course = new Course();
        $course->setTitle($title ?? 'Test Course '.$uid);
        $course->setSlug($slug ?? 'test-course-'.$uid);
        $course->setCategory($category ?? $this->createTestPostCategory());
        $course->setLevel($level ?? CourseLevelEnum::BEGINNER);
        $course->setPublished($published);
        $course->setMetaTitle($metaTitle ?? 'Test Meta Title');
        $course->setMetaDescription($metaDescription ?? 'Test Meta Description');
        $em->persist($course);
        if ($flush) {
            $em->flush();
        }
        return $course;
    }

    protected function createTestPost(
        ?string $title = null,
        ?string $slug = null,
        ?PostCategory $category = null,
        ?UploadedFile $image = null,
        ?string $body = null,
        ?User $author = null,
        ?Course $course = null,
        ?\DateTimeImmutable $published = null,
        ?string $metaTitle = null,
        ?string $metaDescription = null,
        bool $flush = true,
    ): Post {
        $publishedAt = match (true) {
            $published instanceof \DateTimeImmutable => $published,
            $published === true => new \DateTimeImmutable(),
            default => null,
        };
        $em = $this->getEntityManager();
        $post = new Post();
        $uid = bin2hex(random_bytes(4));
        $post->setTitle($title ?? 'Test Post '.$uid);
        $post->setSlug($slug ?? 'test-post-'.$uid);
        $post->setCategory($category ?? $this->createTestPostCategory());
        $post->setBody($body ?? 'Test Content');
        $post->setAuthor($author ?? $this->createTestUser());
        $post->setCourse($course ?? null);
        $post->setImageFile($image ?? null);
        $post->setPublishedAt($publishedAt);
        $post->setMetaTitle($metaTitle ?? 'Test Meta Title');
        $post->setMetaDescription($metaDescription ?? 'Test Meta Description');
        $em->persist($post);
        if ($flush) {
            $em->flush();
        }
        return $post;
    }
    
}

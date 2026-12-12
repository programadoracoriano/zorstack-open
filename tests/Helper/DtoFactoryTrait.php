<?php

namespace App\Tests\Helper;

use App\Dto\Course\CourseInput;
use App\Dto\Post\PostCategoryInput;
use App\Dto\Post\PostInput;
use App\Dto\User\UserCreateInput;
use App\Dto\User\UserEditInput;
use App\Enum\CourseLevelEnum;
use App\Enum\UserRoleEnum;

trait DtoFactoryTrait
{
    /**
     * @param array<string, mixed> $overrides
     */
    protected function createPostInput(array $overrides = []): PostInput
    {
        $uid = bin2hex(random_bytes(4));

        $input = new PostInput();

        $input->title = $overrides['title'] ?? 'Valid Post Title '.$uid;
        $input->slug = $overrides['slug'] ?? 'valid-post-slug-'.$uid;
        $input->body = $overrides['body'] ?? 'Valid post content body that satisfies not blank constraints.';

        $input->publishedAt = $overrides['publishedAt'] ?? null;
        $input->category = array_key_exists('category', $overrides) ? $overrides['category'] : null;
        $input->imageFile = array_key_exists('imageFile', $overrides) ? $overrides['imageFile'] : null;

        $input->metaTitle = array_key_exists('metaTitle', $overrides) ? $overrides['metaTitle'] : null;
        $input->metaDescription = array_key_exists('metaDescription', $overrides) ? $overrides['metaDescription'] : null;

        return $input;
    }
    /**
    * @param array<string, mixed> $overrides
    * @return array<string, mixed>
    */
    protected function createPostFormData(array $overrides = []): array
    {
        $input = $this->createPostInput($overrides);

        return array_filter([
            'post[title]' => $input->title,
            'post[slug]' => $input->slug,
            'post[body]' => $input->body,
            'post[publishedAt]' => $input->publishedAt?->format('Y-m-d\TH:i'),
            'post[category]' => $input->category?->getId(),
            'post[imageFile][file]' => $input->imageFile,
            'post[metaTitle]' => $input->metaTitle,
            'post[metaDescription]' => $input->metaDescription,
        ], static fn (mixed $value): bool => null !== $value);
    }

    protected function createCourseInput(array $overrides = []): CourseInput
    {
        $uid = bin2hex(random_bytes(4));

        $input = new CourseInput();

        $input->title = $overrides['title'] ?? 'Valid Course Title '.$uid;
        $input->slug = $overrides['slug'] ?? 'valid-course-slug-'.$uid;
        $input->level = $overrides['level'] ?? CourseLevelEnum::BEGINNER;
        $input->metaTitle = array_key_exists('metaTitle', $overrides) ? $overrides['metaTitle'] : null;
        $input->metaDescription = array_key_exists('metaDescription', $overrides) ? $overrides['metaDescription'] : null;

        return $input;
    }

    protected function createCourseFormData(array $overrides = []): array
    {
        $input = $this->createCourseInput($overrides);

        return array_filter([
            'course[title]' => $input->title,
            'course[slug]' => $input->slug,
            'course[level]' => $input->level?->value,
            'course[metaTitle]' => $input->metaTitle,
            'course[metaDescription]' => $input->metaDescription,
        ], static fn (mixed $value): bool => null !== $value);
    }

    protected function createPostCategoryInput(array $overrides = []): PostCategoryInput
    {
        $uid = bin2hex(random_bytes(4));

        $input = new PostCategoryInput();

        $input->name = $overrides['name'] ?? 'Valid Post Category Title '.$uid;
        $input->slug = $overrides['slug'] ?? 'valid-post-category-slug-'.$uid;
        return $input;
    }

    protected function createPostCategoryFormData(array $overrides = []): array
    {
        $input = $this->createPostCategoryInput($overrides);

        return array_filter([
            'post_category[name]' => $input->name,
            'post_category[slug]' => $input->slug,
        ], static fn (mixed $value): bool => null !== $value);
    }

    protected function createUserCreateInput(array $overrides = []): UserCreateInput
    {
        $uid = bin2hex(random_bytes(4));

        $input = new UserCreateInput();

        $input->email = $overrides['email'] ?? 'valid-user-'.$uid.'@example.com';
        $input->password = $overrides['password'] ?? 'password123';
        $input->firstName = $overrides['firstName'] ?? 'Valid First Name '.$uid;
        $input->lastName = $overrides['lastName'] ?? 'Valid Last Name '.$uid;
        $input->username = $overrides['username'] ?? 'valid-username-'.$uid;
        $input->role = $overrides['role'] ?? UserRoleEnum::EDITOR;

        return $input;
    }

    protected function createUserCreateFormData(array $overrides = []): array
    {
        $input = $this->createUserCreateInput($overrides);

        return array_filter([
            'user_create[email]' => $input->email,
            'user_create[password][first]' => $input->password,
            'user_create[password][second]' => $input->password,
            'user_create[firstName]' => $input->firstName,
            'user_create[lastName]' => $input->lastName,
            'user_create[username]' => $input->username,
            'user_create[role]' => $this->userRoleFormValue($input->role),
        ], static fn (mixed $value): bool => null !== $value);
    }

    protected function createUserEditInput(array $overrides = []): UserEditInput
    {
        $uid = bin2hex(random_bytes(4));

        $input = new UserEditInput();

        $input->firstName = $overrides['firstName'] ?? 'Valid First Name '.$uid;
        $input->lastName = $overrides['lastName'] ?? 'Valid Last Name '.$uid;
        $input->username = $overrides['username'] ?? 'valid-username-'.$uid;
        $input->role = $overrides['role'] ?? UserRoleEnum::EDITOR;

        return $input;
    }
    protected function createUserEditFormData(array $overrides = []): array
    {
        $input = $this->createUserEditInput($overrides);

        return array_filter([
            'user_edit[firstName]' => $input->firstName,
            'user_edit[lastName]' => $input->lastName,
            'user_edit[username]' => $input->username,
            'user_edit[role]' => $this->userRoleFormValue($input->role),
        ], static fn (mixed $value): bool => null !== $value);
    }

    private function userRoleFormValue(?UserRoleEnum $role): ?string
    {
        return match ($role) {
            UserRoleEnum::ADMIN => '0',
            UserRoleEnum::USER => '1',
            UserRoleEnum::EDITOR => '2',
            UserRoleEnum::STAFF => '3',
            null => null,
        };
    }
}

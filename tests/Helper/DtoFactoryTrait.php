<?php

namespace App\Tests\Helper;

use App\Dto\Course\CourseInput;
use App\Dto\Post\PostInput;
use App\Enum\CourseLevelEnum;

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
}

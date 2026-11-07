<?php

namespace App\Dto\Admin\Course;

use App\Entity\PostCategory;
use App\Enum\CourseLevelEnum;
use Symfony\Component\Validator\Constraints as Assert;

class CourseInput
{
    #[Assert\NotBlank(message: 'post.title.blank')]
    #[Assert\Length(
        min: 3,
        minMessage: 'post.title.too_short',
    )]
    public string $title = '';
    public ?PostCategory $category = null;
    #[Assert\NotBlank(message: 'post.slug.required')]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        message: 'post.slug.invalid'
    )]
    public string $slug = '';
    #[Assert\NotBlank(message: 'post.content.empty')]
    #[Assert\Choice(
        choices: [CourseLevelEnum::BEGINNER, CourseLevelEnum::INTERMEDIATE, CourseLevelEnum::ADVANCED],
        message: 'course.level.invalid'
    )]
    public CourseLevelEnum $level;
    public bool $published = false;
    public ?string $metaTitle = null;
    public ?string $metaDescription = null;
}

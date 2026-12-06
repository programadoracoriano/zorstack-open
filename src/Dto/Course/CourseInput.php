<?php

namespace App\Dto\Course;

use App\Entity\Course;
use App\Entity\PostCategory;
use App\Enum\CourseLevelEnum;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(
    entityClass: Course::class,
    fields: ['slug'],
    errorPath: 'slug',
    message: 'course.slug.unique'
)]
class CourseInput
{
    #[Assert\NotBlank(message: 'post.title.blank')]
    #[Assert\Length(
        min: 3,
        minMessage: 'post.title.too_short',
    )]
    public string $title = '';
    public ?PostCategory $category = null;
    #[Assert\NotBlank(message: 'course.slug.required')]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        message: 'course.slug.invalid'
    )]
    public string $slug = '';
    #[Assert\Choice(
        choices: [CourseLevelEnum::BEGINNER, CourseLevelEnum::INTERMEDIATE, CourseLevelEnum::ADVANCED],
        message: 'course.level.invalid'
    )]
    public CourseLevelEnum $level;
    public bool $published = false;
    public ?string $metaTitle = null;
    public ?string $metaDescription = null;
}

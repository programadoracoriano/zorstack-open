<?php

namespace App\Dto\Post;

use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use App\Entity\PostCategory;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(
    entityClass: PostCategory::class,
    fields: ['name'],
    errorPath: 'name',
    message: 'category.name.unique'
)]
#[UniqueEntity(
    entityClass: PostCategory::class,
    fields: ['slug'],
    errorPath: 'slug',
    message: 'category.slug.unique'
)]
class PostCategoryInput
{
    public ?Uuid $id = null;
    public ?PostCategory $parent = null;
    #[Assert\NotBlank(message: 'category.name.blank')]
    #[Assert\Length(
        min: 3,
        minMessage: 'category.name.too_short',
    )]
    public string $name = '';
    #[Assert\NotBlank(message: 'category.slug.blank')]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        message: 'category.slug.invalid'
    )]
    public string $slug = '';
}

<?php

namespace App\Dto\Post;

use App\Entity\Post;
use App\Entity\PostCategory;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[UniqueEntity(
    entityClass: Post::class,
    fields: ['slug'],
    errorPath: 'slug',
    message: 'post.slug.unique',
    groups: ['create']
)]
#[Vich\Uploadable]
class PostInput
{
    #[Assert\NotBlank(message: 'post.title.blank')]
    #[Assert\Length(
        min: 3,
        minMessage: 'post.title.too_short',
    )]
    public string $title = '';
    public ?PostCategory $category = null;
    #[Vich\UploadableField(mapping: 'post_images', fileNameProperty: 'imageFile', size: 'imageSize')]
    public ?File $imageFile = null;
    #[Assert\NotBlank(message: 'post.slug.required')]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        message: 'post.slug.invalid'
    )]
    public string $slug = '';
    #[Assert\NotBlank(message: 'post.content.empty')]
    public string $body = '';
    public ?\DateTimeImmutable $publishedAt = null;
    public bool $now = false;
    public ?string $metaTitle = null;
    public ?string $metaDescription = null;
}

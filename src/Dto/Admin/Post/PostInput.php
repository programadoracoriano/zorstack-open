<?php

namespace App\Dto\Admin\Post;

use App\Entity\PostCategory;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Attribute as Vich;
use Symfony\Component\Validator\Constraints as Assert;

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
    public bool $published = false;
    public ?string $metaTitle = null;
    public ?string $metaDescription = null;
}

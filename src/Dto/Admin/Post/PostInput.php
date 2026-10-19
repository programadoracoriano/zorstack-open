<?php

namespace App\Dto\Admin\Post;

use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[Vich\Uploadable]
class PostInput {
    public string $title = '';
    #[Vich\UploadableField(mapping: 'post_images', fileNameProperty: 'imageFile', size: 'imageSize')]
    public ?File $imageFile = null;
    public string $slug = '';
    public string $body = '';
}

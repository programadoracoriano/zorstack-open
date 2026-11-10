<?php

namespace App\Dto\Post;

use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use App\Entity\PostCategory;
use Symfony\Component\Uid\Uuid;

#[UniqueEntity(
    entityClass: PostCategory::class,
    fields: ['name'],
    errorPath: 'name',
    message: 'Já existe uma categoria com este nome.'
)]
class PostCategoryInput
{
    public ?Uuid $id = null;
    public ?PostCategory $parent = null;

    public string $name = '';
    public string $slug = '';
}

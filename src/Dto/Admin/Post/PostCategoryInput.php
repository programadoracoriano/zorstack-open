<?php

namespace App\Dto\Admin\Post;

use App\Entity\PostCategory;
use Symfony\Component\Uid\Uuid;

class PostCategoryInput {
    public ?Uuid $id = null;
    public ?PostCategory $parent = null;
    public string $name = '';
    public string $slug = '';
}


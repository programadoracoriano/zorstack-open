<?php

namespace App\Tests\Entity;

use App\Entity\Post;
use App\Entity\PostCategory;
use PHPUnit\Framework\TestCase;

class PostCategoryTest extends TestCase
{
    public function testNameAndSlugCanBeReadAfterSetting(): void
    {
        $category = new PostCategory();

        self::assertSame($category, $category->setName('News'));
        self::assertSame('News', $category->getName());
        self::assertSame($category, $category->setSlug('news'));
        self::assertSame('news', $category->getSlug());
    }

    public function testParentChildRelationshipStaysInSync(): void
    {
        $parent = new PostCategory();
        $child = new PostCategory();

        self::assertSame($parent, $parent->addChild($child));
        self::assertSame($parent, $child->getParent());
        self::assertTrue($parent->getChildren()->contains($child));

        $parent->addChild($child);
        self::assertCount(1, $parent->getChildren());

        self::assertSame($parent, $parent->removeChild($child));
        self::assertNull($child->getParent());
        self::assertFalse($parent->getChildren()->contains($child));
    }

    public function testPostRelationshipStaysInSync(): void
    {
        $category = new PostCategory();
        $post = new Post();

        self::assertSame($category, $category->addPost($post));
        self::assertSame($category, $post->getCategory());
        self::assertTrue($category->getPosts()->contains($post));

        $category->addPost($post);
        self::assertCount(1, $category->getPosts());

        self::assertSame($category, $category->removePost($post));
        self::assertNull($post->getCategory());
        self::assertFalse($category->getPosts()->contains($post));
    }
}

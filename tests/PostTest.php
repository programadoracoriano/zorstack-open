<?php

namespace App\Tests\Entity;

use App\Entity\Post;
use App\Entity\PostCategory;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;

class PostTest extends TestCase
{
    public function testSetAndGetTitle(): void
    {
        $post = new Post();
        $post->setTitle('Meu Artigo de Teste');

        $this->assertSame('Meu Artigo de Teste', $post->getTitle());
    }

    public function testContentAndMetadataCanBeReadAfterSetting(): void
    {
        $post = new Post();
        $category = new PostCategory();
        $author = new User();

        self::assertSame($post, $post->setBody('Article body'));
        self::assertSame('Article body', $post->getBody());
        self::assertSame($post, $post->setSlug('article-slug'));
        self::assertSame('article-slug', $post->getSlug());
        self::assertSame($post, $post->setPublishedAt(new \DateTimeImmutable()));
        self::assertTrue($post->getPublishedAt() instanceof \DateTimeImmutable);
        self::assertSame($post, $post->setMetaTitle('Meta title'));
        self::assertSame('Meta title', $post->getMetaTitle());
        self::assertSame($post, $post->setMetaDescription('Meta description'));
        self::assertSame('Meta description', $post->getMetaDescription());
        self::assertSame($post, $post->setCategory($category));
        self::assertSame($category, $post->getCategory());
        self::assertSame($post, $post->setAuthor($author));
        self::assertSame($author, $post->getAuthor());
    }

    public function testImageMetadataAndFileCanBeReadAfterSetting(): void
    {
        $post = new Post();
        $file = new File(__FILE__);

        $post->setImageName('article.jpg');
        $post->setImageSize(1234);
        $post->setImageFile($file);

        self::assertSame('article.jpg', $post->getImageName());
        self::assertSame(1234, $post->getImageSize());
        self::assertSame($file, $post->getImageFile());
        self::assertInstanceOf(\DateTimeImmutable::class, $post->getUpdatedAt());
    }

    public function testNullImageFileDoesNotChangeTimestamp(): void
    {
        $post = new Post();

        $post->setImageFile(null);

        self::assertNull($post->getImageFile());
        self::assertNull($post->getUpdatedAt());
    }
}

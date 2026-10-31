<?php

namespace App\Tests\Entity;

use App\Entity\ImageGallery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;

class ImageGalleryTest extends TestCase
{
    public function testImageMetadataCanBeReadAfterSetting(): void
    {
        $image = new ImageGallery();

        $image->setImageName('photo.jpg');
        $image->setImageSize(1234);

        self::assertSame('photo.jpg', $image->getImageName());
        self::assertSame(1234, $image->getImageSize());
    }

    public function testSettingAnImageFileUpdatesTheTimestamp(): void
    {
        $image = new ImageGallery();
        $file = new File(__FILE__);

        $image->setImageFile($file);

        self::assertSame($file, $image->getImageFile());
        self::assertInstanceOf(\DateTimeImmutable::class, $image->getUpdatedAt());
    }

    public function testClearingImageFileDoesNotChangeTimestamp(): void
    {
        $image = new ImageGallery();

        $image->setImageFile(null);

        self::assertNull($image->getImageFile());
        self::assertNull($image->getUpdatedAt());
    }
}

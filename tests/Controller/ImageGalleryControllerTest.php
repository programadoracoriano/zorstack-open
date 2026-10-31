<?php

namespace App\Tests\Controller;

use App\Controller\Admin\Media\ImageGalleryController;
use App\Entity\ImageGallery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Vich\UploaderBundle\Storage\StorageInterface;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

class ImageGalleryControllerTest extends ControllerUnitTestCase
{
    public function testGalleryReturnsImagesAsJson(): void
    {
        $image = $this->createStub(ImageGallery::class);
        $image->method('getImageName')->willReturn('photo.jpg');

        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::once())
            ->method('findBy')
            ->with([], ['id' => 'DESC'])
            ->willReturn([$image]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('getRepository')
            ->with(ImageGallery::class)
            ->willReturn($repository);

        $storage = $this->createMock(StorageInterface::class);
        $storage->expects(self::once())
            ->method('resolveUri')
            ->with($image, 'imageFile')
            ->willReturn('/uploads/photo.jpg');

        $response = (new ImageGalleryController())->gallery($entityManager, new UploaderHelper($storage));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            [['url' => '/uploads/photo.jpg', 'name' => 'photo.jpg']],
            json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testUploadReturnsBadRequestWhenFileIsMissing(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $storage = $this->createStub(StorageInterface::class);

        $response = (new ImageGalleryController())->upload(
            Request::create('/api/gallery/image/upload', 'POST'),
            $entityManager,
            new UploaderHelper($storage),
        );

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['error' => 'Nenhum ficheiro enviado.'],
            json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testUploadPersistsFileAndReturnsItsLocation(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'gallery-test-');
        self::assertNotFalse($path);
        file_put_contents($path, 'image');

        try {
            $file = new UploadedFile($path, 'photo.jpg', 'image/jpeg', test: true);
            $entityManager = $this->createMock(EntityManagerInterface::class);
            $entityManager->expects(self::once())
                ->method('persist')
                ->with(self::callback(static fn (mixed $image): bool => $image instanceof ImageGallery
                    && $image->getImageFile() === $file));
            $entityManager->expects(self::once())->method('flush');

            $storage = $this->createMock(StorageInterface::class);
            $storage->expects(self::once())
                ->method('resolveUri')
                ->with(self::isInstanceOf(ImageGallery::class), 'imageFile')
                ->willReturn('/uploads/photo.jpg');

            $request = Request::create('/api/gallery/image/upload', 'POST', files: ['file' => $file]);
            $response = (new ImageGalleryController())->upload($request, $entityManager, new UploaderHelper($storage));

            self::assertSame(200, $response->getStatusCode());
            self::assertSame(
                ['location' => '/uploads/photo.jpg'],
                json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
            );
        } finally {
            unlink($path);
        }
    }
}

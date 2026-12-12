<?php

namespace App\Tests\Controller;

use App\Tests\Helper\DtoFactoryTrait;
use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ImageGalleryControllerTest extends WebTestCase
{
    use DtoFactoryTrait;
    use WebHelperTrait;
    use TestFactoryTrait;
    protected KernelBrowser $client;
    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->url = '/api/gallery/image';
    }

    public function testGalleryReturnsImagesAsJson(): void
    {
        $this->loginAsAdmin();
        $image = $this->createTestUploadedImage();
        $gallery = $this->createTestImageGallery($image);

        $this->client->request('GET', $this->url);
        $response = $this->client->getResponse();

        $this->assertSame(
            200,
            $response->getStatusCode()
        );
        $this->assertSame(
            [['url' => '/images/posts/'.$gallery->getImageName(), 'name' => $gallery->getImageName()]],
            json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testUploadReturnsBadRequestWhenFileIsMissing(): void
    {
        $this->loginAsAdmin();
        $this->client->request('POST', $this->url);

        $response = $this->client->getResponse();

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame(
            ['error' => 'Nenhum ficheiro enviado.'],
            json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }
}

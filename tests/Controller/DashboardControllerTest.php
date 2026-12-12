<?php

namespace App\Tests\Controller;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use App\Tests\Helper\DtoFactoryTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class DashboardControllerTest extends WebTestCase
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
        $this->url = '/admin';
    }
    public function testIndexRendersDashboard(): void
    {
        $this->loginAsAdmin();
        $course = $this->createTestCourse();
        $post = $this->createTestPost();
        $user = $this->createTestUser();

        $crawler = $this->client->request('GET', $this->url);

        $expectectString = $this->trans('admin.dashboard.welcome');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
        $this->assertSelectorTextSame('h1', $expectectString);
        $this->assertSelectorExists('[data-test="courses-count"]');
        $this->assertSelectorExists('[data-test="posts-count"]');
        $this->assertSelectorExists('[data-test="users-count"]');
    }
}

<?php

namespace App\Tests\Controller;

use App\Controller\User\AuthenticationController;
use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class AuthenticationControllerTest extends WebTestCase
{
    use WebHelperTrait;
    use TestFactoryTrait;
    protected KernelBrowser $client;
    protected string $loginUrl;
    protected string $signupUrl;

    public function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->loginUrl = '/login';
        $this->signupUrl = '/signup';
    }
    
    public function testLoginPageSuccessRender(): void
    {
        $expectedText = $this->trans("auth.login.badge");
        $response = $this->client->request('GET', $this->loginUrl);
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($expectedText, $response->html());
    }
}

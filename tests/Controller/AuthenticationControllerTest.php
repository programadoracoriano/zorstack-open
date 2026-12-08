<?php

namespace App\Tests\Controller;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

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
        $expectedText = $this->trans('auth.login.badge');
        $response = $this->client->request('GET', $this->loginUrl);
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($expectedText, $response->html());
    }

    public function testLogin(): void
    {
        $password = 'testpassword';
        $user = $this->createTestUser(password: $password, roles: ['ROLE_ADMIN']);
        $crawler = $this->client->request('GET', $this->loginUrl);
        $form = $crawler->filter('form')->form([
            '_username' => $user->getEmail(),
            '_password' => $password,
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/admin');
    }

    public function testLoginFailure(): void
    {
        $crawler = $this->client->request('GET', $this->loginUrl);
        $form = $crawler->filter('form')->form([
            '_username' => 'nonexistent@example.com',
            '_password' => 'wrongpassword',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects($this->loginUrl);

        // 2. Follow redirect manually in the test
        $this->client->followRedirect();

        // 3. The GET /login returns 200 and shows the error
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="login-error"]');
    }
}

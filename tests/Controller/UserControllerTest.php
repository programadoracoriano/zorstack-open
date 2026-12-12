<?php

namespace App\Tests\Controller;

use App\Enum\UserRoleEnum;
use App\Tests\Helper\DtoFactoryTrait;
use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class UserControllerTest extends WebTestCase
{
    use TestFactoryTrait;
    use WebHelperTrait;
    use DtoFactoryTrait;

    protected KernelBrowser $client;
    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->url = '/admin/users';
    }

    public function testCreateRendersFormWhenNotSubmitted(): void
    {
        $this->loginAsAdmin();

        $this->client->request('GET', $this->url.'/create');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form[name="user_create"]');
    }

    public function testCreateSavesValidUserAndRedirects(): void
    {
        $this->loginAsAdmin();
        $userInput = $this->createUserCreateFormData(['firstName' => 'Created']);
        $crawler = $this->client->request('GET', $this->url.'/create');
        $form = $crawler->filter('form')->form($userInput);

        $this->client->submit($form);
        $this->assertResponseRedirects($this->url);

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="flash-success"]');
        $this->assertStringContainsString('Created', (string) $this->client->getResponse()->getContent());
    }

    public function testEditRendersMappedUserProfile(): void
    {
        $this->loginAsAdmin();
        $profile = $this->createTestUserProfile(
            firstName: 'Mapped',
            lastName: 'Profile',
            user: $this->createTestUser(roles: ['ROLE_EDITOR']),
            username: 'mapped-profile',
        );

        $crawler = $this->client->request('GET', $this->url.'/'.$profile->getId().'/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form[name="user_edit"]');
        $this->assertInputValueSame('user_edit[firstName]', 'Mapped');
        $this->assertInputValueSame('user_edit[lastName]', 'Profile');
        $this->assertInputValueSame('user_edit[username]', 'mapped-profile');
        $selectedValue = $crawler->filter('select[name="user_edit[role]"] option[selected]')->attr('value');
        $this->assertSame('2', $selectedValue);
    }

    public function testEditSavesValidUserProfileAndRedirects(): void
    {
        $this->loginAsAdmin();
        $profile = $this->createTestUserProfile();
        $crawler = $this->client->request('GET', $this->url.'/'.$profile->getId().'/edit');
        $form = $crawler->filter('form')->form($this->createUserEditFormData([
            'firstName' => 'Updated',
            'lastName' => 'Profile',
            'username' => 'updated-profile',
            'role' => UserRoleEnum::STAFF,
        ]));

        $this->client->submit($form);
        $this->assertResponseRedirects($this->url);

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="flash-success"]');
        $this->assertStringContainsString('Updated', (string) $this->client->getResponse()->getContent());
    }

    public function testDetailsRendersUser(): void
    {
        $this->loginAsAdmin();
        $profile = $this->createTestUserProfile(firstName: 'Profile', lastName: 'Details');

        $this->client->request('GET', $this->url.'/'.$profile->getId().'/details');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Profile Details', (string) $this->client->getResponse()->getContent());
    }
}

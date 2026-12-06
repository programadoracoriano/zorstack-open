<?php

namespace App\Tests\LiveComponent;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class UserTableTest extends WebTestCase
{
    use InteractsWithLiveComponents;
    use TestFactoryTrait;
    use WebHelperTrait;
    protected KernelBrowser $client;
    protected array $context = [];
    public function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->context = ['context' => 'user'];
    }

    public function testUserExistsInTable(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $user = $this->createTestUser();
        $userProfile = $this->createTestUserProfile(user: $user);
        $table = $this->createLiveComponent('Tables:UserTable', [], $this->client)
            ->actingAs($admin);

        $html = $table->render()->toString();
        self::assertStringContainsString((string) $userProfile->getFirstName(), $html);
        self::assertStringContainsString((string) $userProfile->getCreatedAt()->format('d/m/Y H:i'), $html);
    }

    public function testUserNotExistsInTable(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $table = $this->createLiveComponent('Tables:UserTable', $this->context, $this->client)
            ->actingAs($admin);

        $html = $table->render()->toString();
        self::assertStringNotContainsString('NonExistentUser', $html);
    }

    public function testLiveSearchUserInTable(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $user = $this->createTestUser();
        $userProfile = $this->createTestUserProfile(user: $user);

        $table = $this->createLiveComponent('Tables:UserTable', $this->context, $this->client)
            ->actingAs($admin);

        $table->set('query', $userProfile->getFirstName());
        $html = $table->render()->toString();
        self::assertStringContainsString((string) $userProfile->getFirstName(), $html);
    }

    public function testLiveSearchUserNotInTable(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $table = $this->createLiveComponent('Tables:UserTable', $this->context, $this->client)
            ->actingAs($admin);

        $table->set('query', 'NonExistentUser');
        $translatedMessage = $this->trans('admin.users.noUsers');
        $html = $table->render()->toString();
        self::assertStringNotContainsString('Non Existent User', $html);
        self::assertStringContainsString($translatedMessage, $html);
    }

    public function testUserTablePaginedInTable(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);
        $runId = bin2hex(random_bytes(3));
        // Create multiple users to ensure pagination
        for ($i = 0; $i < 15; $i++) {
            $user = $this->createTestUser();
            $this->createTestUserProfile(user: $user, firstName: 'John Doe ' . $runId . $i);
        }

        $table = $this->createLiveComponent('Tables:UserTable', ['page' => 2, ], $this->client)
            ->actingAs($admin);
        $table->emit('userSearchUpdated', [
            'query' => 'John Doe',
        ]);
        self::assertSame(1, $table->component()->page);
        self::assertSame('John Doe', $table->component()->query);
        $crawler = $table->render()->crawler();
        self::assertCount(10, $crawler->filter('tbody tr'));
        self::assertStringNotContainsString('Other ', $table->render()->toString());
    }
}

<?php

namespace App\Tests\LiveComponent;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class SearchInputTest extends WebTestCase
{
    use InteractsWithLiveComponents;
    use TestFactoryTrait;
    use WebHelperTrait;
    protected KernelBrowser $client;

    public function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }

    public function testSearchInputEmitsPostSearchUpdatedEvent(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();

        $course = $this->createTestCourse();

        $searchComponent = $this->createLiveComponent('Inputs:SearchInput', [
            'context' => 'post',
            'courseId' => (string) $course->getId(),
        ], $this->client)->actingAs($user);

        // Update the query (automatically triggers the searchUpdated hook)
        $searchComponent->set('query', 'Live');

        // Read the events emitted directly from the last HTTP response of the LiveComponent
        $events = $searchComponent->getEmittedEvents($searchComponent->render());
        self::assertSame([
            [
                'event' => 'coursePostSearchUpdated',
                'data' => [
                    'query' => 'Live',
                    'courseId' => (string) $course->getId(),
                ],
                'target' => null,
                'componentName' => 'Tables:PostTable',
            ],
        ], $events);
        $this->assertStringContainsString('data-model="query"', $searchComponent->render()->toString());
    }

    public function testSearchInputEmitsUserSearchUpdatedEvent(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->createTestUserProfile(user: $user, username: 'admin');
        $this->client->loginUser($user);
        $this->client->disableReboot();

        $searchComponent = $this->createLiveComponent('Inputs:SearchInput', [
            'context' => 'user',
        ], $this->client)->actingAs($user);

        $searchComponent->set('query', 'admin');

        $events = $searchComponent->getEmittedEvents($searchComponent->render());

        self::assertSame([
            [
                'event' => 'userSearchUpdated',
                'data' => [
                    'query' => 'admin',
                ],
                'target' => null,
                'componentName' => 'Tables:UserTable',
            ],
        ], $events);
    }

    public function testLiveSearchRequiresAdminAccess(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->createLiveComponent('Inputs:SearchInput', ['courseId' => Uuid::v4()->toRfc4122()], $this->client)->render();
    }

}

<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PublicLearnPageTest extends WebTestCase
{
    public function testLearnPageRendersCourseListComponent(): void
    {
        $client = static::createClient();
        $client->request('GET', '/learn');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller~="live"]');
        $this->assertSelectorExists('input[data-model="debounce(300)|search"]');
        $this->assertSelectorExists('select[data-model="selectedCategory"]');
        $this->assertSelectorExists('select[data-model="selectedLevel"]');
    }
}

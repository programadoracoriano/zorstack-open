<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class PublicContactTest extends WebTestCase
{
    protected KernelBrowser $client;
    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }
    public function testContactPageRendersForm(): void
    {
        $this->client->request('GET', '/contact');
        $crawler = $this->client->getCrawler();

        $this->assertResponseIsSuccessful();

        $this->assertSelectorTextContains('a.email', 'gualterperinho@zorstack.dev');
    }
}

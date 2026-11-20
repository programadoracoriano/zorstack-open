<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PublicContactTest extends WebTestCase
{
    public function testContactPageRendersForm(): void
    {
        $client = static::createClient();
        $client->request('GET', '/contact');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form[name="contact"]');
        $this->assertSelectorExists('input[name="contact[name]"]');
        $this->assertSelectorExists('input[name="contact[email]"]');
        $this->assertSelectorExists('input[name="contact[subject]"]');
        $this->assertSelectorExists('textarea[name="contact[message]"]');
    }

    public function testContactFormSubmitsAndQueuesEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/contact');

        $buttonCrawler = $crawler->selectButton('Send Message');
        if (0 === count($buttonCrawler)) {
            $buttonCrawler = $crawler->selectButton('Enviar Mensagem');
        }

        $form = $buttonCrawler->form([
            'contact[name]' => 'John Doe',
            'contact[email]' => 'john@example.com',
            'contact[subject]' => 'Inquiry',
            'contact[message]' => 'This is a test message to verify the contact form.',
        ]);

        $client->submit($form);

        $this->assertQueuedEmailCount(1);
        $this->assertResponseRedirects('/contact');
        $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.bg-rose-50');
    }

    public function testContactFormShowsValidationErrorsOnEmptySubmit(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/contact');

        $buttonCrawler = $crawler->selectButton('Send Message');
        if (0 === count($buttonCrawler)) {
            $buttonCrawler = $crawler->selectButton('Enviar Mensagem');
        }

        $form = $buttonCrawler->form([
            'contact[name]' => '',
            'contact[email]' => 'invalid-email',
            'contact[subject]' => '',
            'contact[message]' => '',
        ]);

        $client->submit($form);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('.text-rose-700');
    }
}

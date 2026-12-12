<?php

namespace App\Tests\Controller;

use App\Controller\Admin\PostController;
use App\Dto\Post\PostInput;
use App\Entity\Post;
use App\Entity\User;
use App\Form\Post\PostType;
use App\Service\Post\PostService;
use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use App\Tests\Helper\DtoFactoryTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class PostControllerTest extends WebTestCase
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
        $this->url = '/admin/posts';
    }

    public function testCreateRendersFormWhenNotSubmitted(): void
    {
        $this->loginAsAdmin();
        $crawler = $this->client->request('GET', $this->url . '/create');
        
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="form-wrapper"]');
    }

    public function testCreateSavesValidPostAndRedirects(): void
    {
        $this->loginAsAdmin();
        $image = $this->createTestUploadedImage();
        $postInput = $this->createPostFormData(['title'=>'My New Post', 'imageFile' => $image]);
        
        $crawler = $this->client->request('POST', $this->url . '/create');
        $form = $crawler->filter('form')->form($postInput);

        $this->client->submit($form);
        $this->assertResponseRedirects($this->url);

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="flash-success"]');
        $this->assertStringContainsString('My New Post', $this->client->getResponse()->getContent());
    }

    public function testUpdateRendersMappedPost(): void
    {
        $this->loginAsAdmin();
        $image = $this->createTestUploadedImage();
        $post = $this->createTestPost(image: $image, body: 'Post Content');
        $crawler = $this->client->request('GET', $this->url . '/' . $post->getId() . '/edit');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="form-wrapper"]');
        $this->assertInputValueSame('post[title]', (string) $post->getTitle());
        $this->assertInputValueSame('post[slug]', (string) $post->getSlug());
        $selectedValue = $crawler->filter('select[name="post[category]"] option[selected]')->attr('value');
        $this->assertSame((string) $post->getCategory()->getId(), $selectedValue);
        $this->assertSelectorTextSame('textarea[name="post[body]"]', (string) $post->getBody());
        $this->assertInputValueSame('post[metaTitle]', (string) $post->getMetaTitle());
        $this->assertSelectorTextSame('textarea[name="post[metaDescription]"]', (string) $post->getMetaDescription());
        $this->assertSelectorExists('input[type="file"][name="post[imageFile][file]"]');
        $this->assertSelectorExists('#image-preview[src]');
    }

    public function testUpdateSavesValidPostAndRedirects(): void
    {
        $this->loginAsAdmin();
        $image = $this->createTestUploadedImage();
        $post = $this->createTestPost(image: $image, body: 'Post Content');
        $newData = $this->createPostFormData(['title' => 'Updated Post', 'imageFile' => $image]);
        $crawler = $this->client->request('GET', $this->url . '/' . $post->getId() . '/edit');
        $form = $crawler->filter('form')->form($newData);

        $this->client->submit($form);
        $this->assertResponseRedirects($this->url);

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="flash-success"]');
        $this->assertStringContainsString('Updated Post', $this->client->getResponse()->getContent());
    }

    public function testPostDetailsRendersPost(): void
    {
        $this->loginAsAdmin();
        $image = $this->createTestUploadedImage();
        $post = $this->createTestPost(image: $image, body: 'Post Content');
        $crawler = $this->client->request('GET', $this->url . '/' . $post->getId());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('article');
        $this->assertSelectorExists('[data-test="post-title"]');
    }

    public function testDeleteRemovesPostWithValidCsrfToken(): void
    {
        $this->loginAsAdmin();
        $image = $this->createTestUploadedImage();
        $post = $this->createTestPost(image: $image, body: 'Post Content');

        $crawler = $this->client->request('GET', $this->url);
        $this->assertResponseIsSuccessful();

        // Get the delete button in the row of this specific post
        $deleteButton = $crawler
        ->filter('tr')
        ->reduce(static fn ($row): bool => str_contains($row->text(), (string) $post->getTitle()))
        ->filter('[data-testid="posts-delete-button"]');

        $this->assertCount(1, $deleteButton);

        // Extract the real URL and CSRF token generated by Twig inside the onclick="openDeleteModal(...)"
        $onclick = (string) $deleteButton->attr('onclick');
        preg_match("/openDeleteModal\('([^']+)',\s*'[^']*',\s*'([^']+)'\)/", $onclick, $matches);
        $this->assertCount(3, $matches);

        [$fullMatch, $deleteUrl, $csrfToken] = $matches;

        // Trigger the POST exactly as the modal does when confirming
        $this->client->request('POST', $deleteUrl, [
            '_token' => $csrfToken,
        ]);

        $this->assertResponseRedirects($this->url);
        $this->client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-test="flash-success"]');
        $this->assertStringNotContainsString((string) $post->getTitle(), (string) $this->client->getResponse()->getContent());
    }
}

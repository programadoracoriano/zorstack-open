<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\Security\TotpService;
use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TwoFactorAuthTest extends WebTestCase
{
    use TestFactoryTrait;
    use WebHelperTrait;
    protected KernelBrowser $client;
    protected function tearDown(): void
    {
        $_ENV['ADMIN_TOTP_MANDATORY'] = 'false';
        $_SERVER['ADMIN_TOTP_MANDATORY'] = 'false';
        putenv('ADMIN_TOTP_MANDATORY=false');

        parent::tearDown();
    }
    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }
    public function testNormalUserWithoutTotpIsNotForcedIntoSetup(): void
    {
        $user = $this->createTestUser('normal_no2fa@zorstack.test', 'password', ['ROLE_USER'], false, null);
        $this->client->loginUser($user);

        $this->client->request('GET', '/user/settings');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Disabled');
    }

    public function testNormalUserCanEnableVerifyAndDisableTotp(): void
    {
        $container = static::getContainer();
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        $user = $this->createTestUser('normal_optin@zorstack.test', 'password', ['ROLE_USER'], false, null);
        $this->client->loginUser($user);

        // 1. Visit 2FA setup page
        $crawler = $this->client->request('GET', '/user/settings/2fa/setup');
        $this->assertResponseIsSuccessful();

        $secret = trim($crawler->filter('code')->text());
        $this->assertNotEmpty($secret);
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);

        // 2. Submit valid TOTP code to enable 2FA
        $validCode = $totpService->getCode($secret);
        $form = $crawler->selectButton('Verify & Enable 2FA')->form([
            'code' => $validCode,
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/user/settings');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Enabled');

        // 3. Normal user can disable 2FA with valid TOTP code
        $crawler = $this->client->request('GET', '/user/settings/2fa/disable');
        $this->assertResponseIsSuccessful();

        $disableForm = $crawler->selectButton('Confirm & Disable 2FA')->form([
            'code' => $totpService->getCode($secret),
        ]);
        $this->client->submit($disableForm);

        $this->assertResponseRedirects('/user/settings');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('body', 'Disabled');
    }

    public function testAdminWithoutTotpIsForcedToSetupBeforeAccessingAdmin(): void
    {
        $_ENV['ADMIN_TOTP_MANDATORY'] = 'true';
        $container = static::getContainer();
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        $admin = $this->createTestUser('admin_no2fa@zorstack.test', 'password', ['ROLE_ADMIN'], false, null);
        $this->client->loginUser($admin);

        // Attempting to access /admin redirects to /user/settings/2fa/setup
        $this->client->request('GET', '/admin');
        $this->assertResponseRedirects('/user/settings/2fa/setup');

        $crawler = $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Administrator 2FA Required');

        // Complete mandatory 2FA setup
        $secret = trim($crawler->filter('code')->text());
        $form = $crawler->selectButton('Verify & Enable 2FA')->form([
            'code' => $totpService->getCode($secret),
        ]);
        $this->client->submit($form);

        // Redirects back to the originally requested /admin URL
        $this->assertResponseRedirects('http://localhost/admin');
    }

    public function testAdminWithTotpMustVerifyAndCannotDisableTotp(): void
    {
        $container = static::getContainer();
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        $secret = $totpService->generateSecret();
        $admin = $this->createTestUser('admin_with2fa@zorstack.test', 'password', ['ROLE_ADMIN'], true, $secret);
        $this->client->loginUser($admin);

        // 1. Accessing /admin without 2fa_verified in session redirects to /user/2fa
        $this->client->request('GET', '/admin');
        $this->assertResponseRedirects('/user/2fa');

        $crawler = $this->client->followRedirect();
        $this->assertResponseIsSuccessful();

        // 2. Submit valid TOTP code on /user/2fa
        $form = $crawler->selectButton('Verify Code')->form([
            'code' => $totpService->getCode($secret),
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('http://localhost/admin');

        // 3. Admin cannot disable 2FA
        $this->client->request('GET', '/user/settings/2fa/disable');
        $this->assertResponseRedirects('/user/settings');

        /** @var EntityManagerInterface $freshEm */
        $freshEm = static::getContainer()->get(EntityManagerInterface::class);
        $reloadedAdmin = $freshEm->getRepository(User::class)->findOneBy(['email' => 'admin_with2fa@zorstack.test']);
        $this->assertInstanceOf(User::class, $reloadedAdmin);
        $this->assertTrue($reloadedAdmin->isTotpEnabled());
        $this->assertSame($secret, $reloadedAdmin->getTotpSecret());
    }

    public function testLoginFormRequiresTotpCodeOnlyWhenTotpIsEnabled(): void
    {
        $container = static::getContainer();

        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        // 1. User without 2FA can log in leaving _totp_code empty
        $this->createTestUser('login_no2fa@zorstack.test', 'password', ['ROLE_USER'], false, null);
        $crawler = $this->client->request('GET', '/login');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="_totp_code"]');

        $form = $crawler->selectButton('Entrar')->form([
            '_username' => 'login_no2fa@zorstack.test',
            '_password' => 'password',
            '_totp_code' => '',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin');

        // Logout before testing admin with 2FA
        $this->client->request('GET', '/logout');

        // 2. Admin with 2FA enabled fails login if _totp_code is omitted
        $secret = $totpService->generateSecret();
        $this->createTestUser('login_admin2fa@zorstack.test', 'password', ['ROLE_ADMIN'], true, $secret);

        $crawler = $this->client->request('GET', '/login');
        $formMissing2fa = $crawler->selectButton('Entrar')->form([
            '_username' => 'login_admin2fa@zorstack.test',
            '_password' => 'password',
            '_totp_code' => '',
        ]);
        $this->client->submit($formMissing2fa);
        $this->assertResponseRedirects('/login');
        $crawler = $this->client->followRedirect();
        $this->assertSelectorTextContains('body', 'Two-factor authentication code is required.');

        // 3. Admin with 2FA enabled succeeds when providing valid _totp_code on login form
        $validCode = $totpService->getCode($secret);
        $formValid2fa = $crawler->selectButton('Entrar')->form([
            '_username' => 'login_admin2fa@zorstack.test',
            '_password' => 'password',
            '_totp_code' => $validCode,
        ]);
        $this->client->submit($formValid2fa);
        $this->assertResponseRedirects('/admin');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
    }
}

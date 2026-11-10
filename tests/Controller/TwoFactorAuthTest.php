<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\Security\TotpService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TwoFactorAuthTest extends WebTestCase
{
    /**
     * @param list<string> $roles
     */
    private function createTestUser(EntityManagerInterface $em, string $email, array $roles, bool $totpEnabled = false, ?string $totpSecret = null, string $plainPassword = 'password123'): User
    {
        $existing = $em->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existing instanceof User) {
            $em->remove($existing);
            $em->flush();
        }

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($hasher->hashPassword($user, $plainPassword));
        $user->setRoles($roles);
        $user->setTotpEnabled($totpEnabled);
        $user->setTotpSecret($totpSecret);

        $em->persist($user);
        $em->flush();

        return $user;
    }

    public function testNormalUserWithoutTotpIsNotForcedIntoSetup(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);

        $user = $this->createTestUser($em, 'normal_no2fa@zorstack.test', ['ROLE_USER'], false, null);
        $client->loginUser($user);

        $client->request('GET', '/user/settings');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Disabled');
    }

    public function testNormalUserCanEnableVerifyAndDisableTotp(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        $user = $this->createTestUser($em, 'normal_optin@zorstack.test', ['ROLE_USER'], false, null);
        $client->loginUser($user);

        // 1. Visit 2FA setup page
        $crawler = $client->request('GET', '/user/settings/2fa/setup');
        $this->assertResponseIsSuccessful();

        $secret = trim($crawler->filter('code')->text());
        $this->assertNotEmpty($secret);
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);

        // 2. Submit valid TOTP code to enable 2FA
        $validCode = $totpService->getCode($secret);
        $form = $crawler->selectButton('Verify & Enable 2FA')->form([
            'code' => $validCode,
        ]);
        $client->submit($form);

        $this->assertResponseRedirects('/user/settings');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Enabled');

        // 3. Normal user can disable 2FA with valid TOTP code
        $crawler = $client->request('GET', '/user/settings/2fa/disable');
        $this->assertResponseIsSuccessful();

        $disableForm = $crawler->selectButton('Confirm & Disable 2FA')->form([
            'code' => $totpService->getCode($secret),
        ]);
        $client->submit($disableForm);

        $this->assertResponseRedirects('/user/settings');
        $client->followRedirect();
        $this->assertSelectorTextContains('body', 'Disabled');
    }

    public function testAdminWithoutTotpIsForcedToSetupBeforeAccessingAdmin(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        $admin = $this->createTestUser($em, 'admin_no2fa@zorstack.test', ['ROLE_ADMIN'], false, null);
        $client->loginUser($admin);

        // Attempting to access /admin redirects to /user/settings/2fa/setup
        $client->request('GET', '/admin');
        $this->assertResponseRedirects('/user/settings/2fa/setup');

        $crawler = $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Administrator 2FA Required');

        // Complete mandatory 2FA setup
        $secret = trim($crawler->filter('code')->text());
        $form = $crawler->selectButton('Verify & Enable 2FA')->form([
            'code' => $totpService->getCode($secret),
        ]);
        $client->submit($form);

        // Redirects back to the originally requested /admin URL
        $this->assertResponseRedirects('http://localhost/admin');
    }

    public function testAdminWithTotpMustVerifyAndCannotDisableTotp(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        $secret = $totpService->generateSecret();
        $admin = $this->createTestUser($em, 'admin_with2fa@zorstack.test', ['ROLE_ADMIN'], true, $secret);
        $client->loginUser($admin);

        // 1. Accessing /admin without 2fa_verified in session redirects to /user/2fa
        $client->request('GET', '/admin');
        $this->assertResponseRedirects('/user/2fa');

        $crawler = $client->followRedirect();
        $this->assertResponseIsSuccessful();

        // 2. Submit valid TOTP code on /user/2fa
        $form = $crawler->selectButton('Verify Code')->form([
            'code' => $totpService->getCode($secret),
        ]);
        $client->submit($form);

        $this->assertResponseRedirects('http://localhost/admin');

        // 3. Admin cannot disable 2FA
        $client->request('GET', '/user/settings/2fa/disable');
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
        $client = static::createClient();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        /** @var TotpService $totpService */
        $totpService = $container->get(TotpService::class);

        // 1. User without 2FA can log in leaving _totp_code empty
        $this->createTestUser($em, 'login_no2fa@zorstack.test', ['ROLE_USER'], false, null, 'secret123');
        $crawler = $client->request('GET', '/login');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="_totp_code"]');

        $form = $crawler->selectButton('Entrar')->form([
            '_username' => 'login_no2fa@zorstack.test',
            '_password' => 'secret123',
            '_totp_code' => '',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/admin');

        // Logout before testing admin with 2FA
        $client->request('GET', '/logout');

        // 2. Admin with 2FA enabled fails login if _totp_code is omitted
        $secret = $totpService->generateSecret();
        $this->createTestUser($em, 'login_admin2fa@zorstack.test', ['ROLE_ADMIN'], true, $secret, 'secret123');

        $crawler = $client->request('GET', '/login');
        $formMissing2fa = $crawler->selectButton('Entrar')->form([
            '_username' => 'login_admin2fa@zorstack.test',
            '_password' => 'secret123',
            '_totp_code' => '',
        ]);
        $client->submit($formMissing2fa);
        $this->assertResponseRedirects('/login');
        $crawler = $client->followRedirect();
        $this->assertSelectorTextContains('body', 'Two-factor authentication code is required.');

        // 3. Admin with 2FA enabled succeeds when providing valid _totp_code on login form
        $validCode = $totpService->getCode($secret);
        $formValid2fa = $crawler->selectButton('Entrar')->form([
            '_username' => 'login_admin2fa@zorstack.test',
            '_password' => 'secret123',
            '_totp_code' => $validCode,
        ]);
        $client->submit($formValid2fa);
        $this->assertResponseRedirects('/admin');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
    }
}

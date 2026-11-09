<?php

namespace App\Controller\User;

use App\Entity\User;
use App\EventSubscriber\UserTwoFactorSubscriber;
use App\Form\User\TwoFactorDisableType;
use App\Form\User\TwoFactorEnableType;
use App\Service\Security\TotpService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class SettingsController extends AbstractController
{
    #[Route('/user/settings', name: 'user_settings', methods: ['GET'])]
    public function index(#[CurrentUser] ?User $user): Response
    {
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $twoFactorEnabled = $user->isTotpEnabled() && null !== $user->getTotpSecret() && '' !== $user->getTotpSecret();

        return $this->render('user/settings.html.twig', [
            'twoFactorEnabled' => $twoFactorEnabled,
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    #[Route('/user/settings/2fa/setup', name: 'user_settings_2fa_setup', methods: ['GET', 'POST'])]
    public function twoFactorSetup(
        Request $request,
        EntityManagerInterface $em,
        TotpService $totpService,
        #[CurrentUser] ?User $user,
    ): Response {
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $session = $request->getSession();
        $pendingSecret = $session->get('2fa_pending_secret');
        $secretTimestamp = $session->get('2fa_pending_secret_time');
        $secretMaxAge = 600; // 10 minutes

        // Generate new secret on GET or if expired
        $isGetRequest = $request->isMethod('GET');
        $shouldRegenerateSecret = !\is_string($pendingSecret) || '' === $pendingSecret || !\is_int($secretTimestamp)
            || ($isGetRequest && (time() - $secretTimestamp) > $secretMaxAge);

        if ($shouldRegenerateSecret) {
            $pendingSecret = $totpService->generateSecret();
            $session->set('2fa_pending_secret', $pendingSecret);
            $session->set('2fa_pending_secret_time', time());
        }

        // Generate QR code
        $label = (string) $user->getEmail();
        $issuer = 'Zorstack';
        $uri = $totpService->getProvisioningUri($label, $issuer, $pendingSecret);
        $qrSvg = $totpService->generateInlineSvgQr($uri, 200);

        $form = $this->createForm(TwoFactorEnableType::class);
        $form->handleRequest($request);
        $error = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $rawCode = $form->get('code')->getData();
            $code = \is_string($rawCode) ? $rawCode : '';

            if ($totpService->verifyCode($pendingSecret, $code)) {
                // Save the secret and enable 2FA
                $user->setTotpSecret($pendingSecret);
                $user->setTotpEnabled(true);
                $em->flush();

                // Clean up session and mark session as 2FA verified
                $session->remove('2fa_pending_secret');
                $session->remove('2fa_pending_secret_time');
                $session->set(UserTwoFactorSubscriber::SESSION_KEY, true);

                $this->addFlash('success', 'Two-factor authentication enabled.');

                $targetPath = $session->get(UserTwoFactorSubscriber::TARGET_PATH_KEY);
                $session->remove(UserTwoFactorSubscriber::TARGET_PATH_KEY);

                if (\is_string($targetPath) && '' !== $targetPath) {
                    return $this->redirect($targetPath);
                }

                return $this->redirectToRoute($user->isAdmin() ? 'admin_dashboard' : 'user_settings');
            }

            $error = 'Invalid authentication code. Please try again.';
        }

        $isForcedAdminSetup = $user->isAdmin() && (!$user->isTotpEnabled() || !$user->getTotpSecret());

        return $this->render('user/modals/2fa_setup.html.twig', [
            'form' => $form->createView(),
            'qrSvg' => $qrSvg,
            'secret' => $pendingSecret,
            'error' => $error,
            'isForcedAdminSetup' => $isForcedAdminSetup,
        ]);
    }

    #[Route('/user/settings/2fa/setup/cancel', name: 'user_settings_2fa_setup_cancel', methods: ['POST'])]
    public function twoFactorSetupCancel(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('2fa_setup_cancel', (string) $request->request->get('_token'))) {
            return new Response(null, Response::HTTP_FORBIDDEN);
        }

        $session = $request->getSession();
        $session->remove('2fa_pending_secret');
        $session->remove('2fa_pending_secret_time');

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/user/settings/2fa/disable', name: 'user_settings_2fa_disable', methods: ['GET', 'POST'])]
    public function twoFactorDisable(
        Request $request,
        EntityManagerInterface $em,
        TotpService $totpService,
        #[CurrentUser] ?User $user,
    ): Response {
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        // TOTP is mandatory for admins and cannot be disabled
        if ($user->isAdmin()) {
            $this->addFlash('error', 'Two-factor authentication is mandatory for administrators and cannot be disabled.');

            return $this->redirectToRoute('user_settings');
        }

        if (!$user->isTotpEnabled() || !$user->getTotpSecret()) {
            return $this->redirectToRoute('user_settings');
        }

        $form = $this->createForm(TwoFactorDisableType::class);
        $form->handleRequest($request);
        $error = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $rawCode = $form->get('code')->getData();
            $code = \is_string($rawCode) ? $rawCode : '';

            if ($totpService->verifyCode($user->getTotpSecret(), $code)) {
                $user->setTotpEnabled(false);
                $user->setTotpSecret(null);
                $em->flush();

                $request->getSession()->remove(UserTwoFactorSubscriber::SESSION_KEY);

                $this->addFlash('success', 'Two-factor authentication disabled.');

                return $this->redirectToRoute('user_settings');
            }

            $error = 'Invalid authentication code. Please try again.';
        }

        return $this->render('user/modals/2fa_disable.html.twig', [
            'form' => $form->createView(),
            'error' => $error,
        ]);
    }
}

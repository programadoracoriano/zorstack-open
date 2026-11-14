<?php

namespace App\Controller\User;

use App\Security\Voter\UserAuthVoter;
use App\Entity\User;
use App\EventSubscriber\UserTwoFactorSubscriber;
use App\Form\User\TwoFactorEnableType;
use App\Service\Security\TotpService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class TwoFactorController extends AbstractController
{
    #[Route('/user/2fa', name: 'user_2fa', methods: ['GET', 'POST'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function verify(
        Request $request,
        TotpService $totpService,
        #[CurrentUser] ?User $user,
        #[Autowire(env: 'bool:ADMIN_TOTP_MANDATORY')] bool $adminTotpMandatory = true,
    ): Response | bool {
        if (!$user instanceof User) {
            return false;
        }
        $hasAdminAccess = $this->isGranted('ROLE_STAFF') || $this->isGranted('ROLE_ADMIN');
        if (!$user->isTotpEnabled() || !$user->getTotpSecret()) {
            return $this->redirectToRoute($adminTotpMandatory ? 'user_settings_2fa_setup' : 'public_home');
        }

        $session = $request->getSession();
        if (true === $session->get(UserTwoFactorSubscriber::SESSION_KEY)) {
            return $this->redirectToRoute($hasAdminAccess ? 'admin_dashboard' : 'public_home');
        }

        $form = $this->createForm(TwoFactorEnableType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $rawCode = $form->get('code')->getData();
            $code = \is_string($rawCode) ? $rawCode : '';

            if ($totpService->verifyCode($user->getTotpSecret(), $code)) {
                $session->set(UserTwoFactorSubscriber::SESSION_KEY, true);

                $targetPath = $session->get(UserTwoFactorSubscriber::TARGET_PATH_KEY);
                $session->remove(UserTwoFactorSubscriber::TARGET_PATH_KEY);

                if (\is_string($targetPath) && '' !== $targetPath) {
                    return $this->redirect($targetPath);
                }

                return $this->redirectToRoute($hasAdminAccess ? 'admin_dashboard' : 'public_home');
            }

            $this->addFlash('error', 'Invalid authentication code. Please try again.');
        }

        return $this->render('user/2fa_verify.html.twig', [
            'form' => $form,
        ]);
    }
}

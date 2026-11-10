<?php

namespace App\Controller\User;

use App\Entity\User;
use App\EventSubscriber\UserTwoFactorSubscriber;
use App\Form\User\TwoFactorEnableType;
use App\Service\Security\TotpService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class TwoFactorController extends AbstractController
{
    #[Route('/panel/2fa', name: 'user_2fa', methods: ['GET', 'POST'])]
    public function verify(
        Request $request,
        TotpService $totpService,
        #[CurrentUser] ?User $user,
    ): Response {
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        // If 2FA not enabled, send admins to setup and normal users to home
        if (!$user->isTotpEnabled() || !$user->getTotpSecret()) {
            return $this->redirectToRoute($user->isAdmin() ? 'user_settings_2fa_setup' : 'public_home');
        }

        $session = $request->getSession();
        if (true === $session->get(UserTwoFactorSubscriber::SESSION_KEY)) {
            return $this->redirectToRoute($user->isAdmin() ? 'admin_dashboard' : 'public_home');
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

                return $this->redirectToRoute($user->isAdmin() ? 'admin_dashboard' : 'public_home');
            }

            $this->addFlash('error', 'Invalid authentication code. Please try again.');
        }

        return $this->render('user/2fa_verify.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}

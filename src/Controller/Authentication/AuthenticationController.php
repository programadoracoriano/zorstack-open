<?php

namespace App\Controller\Authentication;

use App\Dto\Auth\UserInput;
use App\Form\UserSignupType;
use App\Service\User\AuthService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class AuthenticationController extends AbstractController
{
    public function __construct(private readonly AuthService $authService, private readonly Security $security)
    {
    }
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->security->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return $this->redirectToRoute('public_home'); // Substitui pela tua rota de destino
        }
        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('authentication/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route(path: '/signup', name: 'app_signup', methods: ['GET','POST'])]
    public function signup(UserInput $user, Request $request): Response
    {
        if ($this->security->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return $this->redirectToRoute('public_home');
        }
        $form = $this->createForm(UserSignupType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->authService->createUser($user, 'ROLE_ADMIN');
            return $this->redirectToRoute('app_login');
        }
        return $this->render('authentication/signup.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}

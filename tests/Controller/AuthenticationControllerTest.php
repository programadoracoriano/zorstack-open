<?php

namespace App\Tests\Controller;

use App\Controller\User\AuthenticationController;
use App\Service\User\AuthService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class AuthenticationControllerTest extends ControllerUnitTestCase
{
    public function testLoginRendersLastUsernameAndError(): void
    {
        $authenticationUtils = $this->createMock(AuthenticationUtils::class);
        $authenticationUtils->expects(self::once())->method('getLastAuthenticationError')->willReturn(null);
        $authenticationUtils->expects(self::once())->method('getLastUsername')->willReturn('user@example.com');

        $twig = $this->createTwig('<form></form>');
        $twig->expects(self::once())
            ->method('render')
            ->with('authentication/login.html.twig', [
                'last_username' => 'user@example.com',
                'error' => null,
            ]);

        $controller = new AuthenticationController($this->createStub(AuthService::class), $this->createStub(Security::class));
        $this->setControllerServices($controller, ['twig' => $twig]);

        $response = $controller->login($authenticationUtils);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<form></form>', $response->getContent());
    }

    public function testSignupRendersFormWhenNotSubmitted(): void
    {
        $formView = new \Symfony\Component\Form\FormView();
        $form = $this->createMock(\Symfony\Component\Form\FormInterface::class);
        $form->expects(self::once())->method('handleRequest')->with(self::isInstanceOf(Request::class))->willReturnSelf();
        $form->expects(self::atLeastOnce())->method("isSubmitted")->willReturn(false);
        $form->expects(self::once())->method('createView')->willReturn($formView);

        $formFactory = $this->createMock(\Symfony\Component\Form\FormFactoryInterface::class);
        $formFactory->expects(self::once())->method('create')->willReturn($form);

        $twig = $this->createTwig('<form></form>');
        $twig->expects(self::once())
            ->method('render')
            ->with('authentication/signup.html.twig', ['form' => $formView]);

        $controller = new AuthenticationController($this->createStub(AuthService::class), $this->createStub(Security::class));
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'twig' => $twig,
        ]);

        $response = $controller->signup(new \App\Dto\User\UserAuthInput(), Request::create('/signup'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<form></form>', $response->getContent());
    }

    public function testSignupCreatesUserAndRedirectsWhenValid(): void
    {
        $userInput = new \App\Dto\User\UserAuthInput();
        $form = $this->createStub(\Symfony\Component\Form\FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);

        $formFactory = $this->createStub(\Symfony\Component\Form\FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        $userService = $this->createMock(AuthService::class);
        $userService->expects(self::once())->method('createUser')->with($userInput, 'ROLE_USER');
        $router = $this->createRouter('/login');
        $router->expects(self::once())->method('generate')->with('app_login')->willReturn('/login');

        $controller = new AuthenticationController($userService, $this->createStub(Security::class));
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'router' => $router,
        ]);

        $response = $controller->signup($userInput, Request::create('/signup', 'POST'));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->headers->get('Location'));
    }

    public function testLogoutIsInterceptedByFirewall(): void
    {
        $this->expectException(\LogicException::class);
        (new AuthenticationController($this->createStub(AuthService::class), $this->createStub(Security::class)))->logout();
    }
}

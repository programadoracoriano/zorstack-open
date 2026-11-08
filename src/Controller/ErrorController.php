<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ErrorController extends AbstractController
{
    #[Route('/no-permission', name: 'no_permission')]
    public function noPermission(): Response
    {
        return $this->render('error/no_permission.html.twig');
    }
}

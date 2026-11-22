<?php

namespace App\Controller\Public;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PublicAuthorController extends AbstractController
{
    #[Route('/author', name: 'app_author', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('author/index.html.twig');
    }
}

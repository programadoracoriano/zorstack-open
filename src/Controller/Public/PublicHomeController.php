<?php

namespace App\Controller\Public;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Rami\SeoBundle\Metas\MetaTagsManagerInterface;

class PublicHomeController extends AbstractController
{
    #[Route('/', name: 'public_home')]
    public function index(MetaTagsManagerInterface $metaTags, TranslatorInterface $translator): Response
    {
        $metaTags->setTitle($translator->trans('common.metaTitle'));
        $metaTags->setDescription($translator->trans('common.metaDescription'));
        $metaTags->setKeywords(explode(',', $translator->trans('common.keywords')));
        return $this->render('public/home.html.twig');
    }
}

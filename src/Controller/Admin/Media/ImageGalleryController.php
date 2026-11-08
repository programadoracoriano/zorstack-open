<?php

namespace App\Controller\Admin\Media;

use App\Security\Voter\UserAuthVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\ImageGallery;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;
use Symfony\Component\HttpFoundation\Response;

class ImageGalleryController extends AbstractController
{
    #[Route('/api/gallery/image', name: 'app_image_gallery', methods: ['GET'])]
    public function gallery(EntityManagerInterface $em, UploaderHelper $uploaderHelper): JsonResponse
    {
        $images = $em->getRepository(ImageGallery::class)->findBy([], ['id' => 'DESC']);

        $data = [];
        foreach ($images as $image) {
            $data[] = [
                'url' => $uploaderHelper->asset($image, 'imageFile'),
                'name' => $image->getImageName()
            ];
        }

        return new JsonResponse($data);
    }
    #[Route('/api/gallery/image/upload', name: 'app_image_upload', methods: ['POST'])]
    #[IsGranted(UserAuthVoter::CREATE, message: 'admin.common.noPermissions')]
    public function upload(
        Request $request,
        EntityManagerInterface $em,
        UploaderHelper $uploaderHelper,
    ): JsonResponse {
        /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $uploadedFile */
        $uploadedFile = $request->files->get('file');

        if (!$uploadedFile) {
            return new JsonResponse(['error' => 'Nenhum ficheiro enviado.'], Response::HTTP_BAD_REQUEST);
        }
        $image = new ImageGallery();

        $image->setImageFile($uploadedFile);

        $em->persist($image);
        $em->flush();

        $publicPath = $uploaderHelper->asset($image, 'imageFile');

        return new JsonResponse([
            'location' => $publicPath
        ]);
    }
}

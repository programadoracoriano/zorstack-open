<?php

namespace App\Twig\Components;

use App\Entity\Post;
use App\Repository\PostRepository;
use App\Security\Voter\UserAuthVoter;
use App\Service\Post\PostService;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Tables:PostTable', template: 'components/tables/post_table.html.twig')]
#[IsGranted(UserAuthVoter::VIEW)]
class PostTable
{
    use DefaultActionTrait;

    #[LiveProp(writable: true, url: true)]
    public string $query = '';

    #[LiveProp]
    public ?string $courseId = null;

    #[LiveProp(url: true)]
    public int $page = 1;

    public function __construct(
        private PostRepository $postRepository,
        private PostService $postService,
        private PaginatorInterface $paginator,
    ) {
    }

    #[LiveListener('coursePostSearchUpdated')]
    public function updateSearch(#[LiveArg] string $query, #[LiveArg] ?string $courseId = null): void
    {
        if ($courseId === $this->courseId) {
            $this->query = $query;
            $this->page = 1;
        }
    }

    #[LiveAction]
    public function move(#[LiveArg] string $postId, #[LiveArg] string $direction): void
    {
        if (null === $this->courseId) {
            throw new NotFoundHttpException('Posts can only be moved within a course.');
        }

        if (!in_array($direction, ['up', 'down'], true)) {
            throw new BadRequestHttpException('Invalid post move direction.');
        }

        if (!Uuid::isValid($postId)) {
            throw new BadRequestHttpException('Invalid post ID.');
        }

        $post = $this->postRepository->find($postId);
        if (null === $post || (string) $post->getCourse()?->getId() !== $this->courseId) {
            throw new NotFoundHttpException('Post not found in this course.');
        }

        $this->postService->movePost($post, $direction);
    }

    /**
     * @return SlidingPagination<int, Post>|array<int, Post>
     */
    public function getPosts(): SlidingPagination|array
    {
        if (null === $this->courseId) {
            $builder = $this->postRepository->createQueryBuilder('p')->orderBy('p.id', 'DESC');
            if ('' !== trim($this->query)) {
                $builder->andWhere('p.title LIKE :query')->setParameter('query', '%'.$this->query.'%');
            }

            $pagination = $this->paginator->paginate($builder->getQuery(), max(1, $this->page), 10);
            if (!$pagination instanceof SlidingPagination) {
                throw new \LogicException('Expected a sliding pagination for the posts list.');
            }
            $pagination->setUsedRoute('admin_post_list');
            $pagination->setParam('query', '' === $this->query ? null : $this->query);

            return $pagination;
        }

        if ('' === trim($this->query)) {
            return $this->postRepository->findBy(
                ['course' => $this->courseId],
                ['position' => 'ASC', 'id' => 'ASC']
            );
        }

        return $this->postRepository->findBySearchQueryAndCourse($this->query, $this->courseId);
    }
}

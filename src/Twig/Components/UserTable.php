<?php

namespace App\Twig\Components;

use App\Entity\UserProfile;
use App\Repository\UserProfileRepository;
use App\Security\Voter\UserAuthVoter;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Extension\AbstractExtension;

#[AsLiveComponent('Tables:UserTable', template: 'components/tables/user_table.html.twig')]
#[IsGranted(UserAuthVoter::VIEW)]
class UserTable extends AbstractExtension
{
    use DefaultActionTrait;

    #[LiveProp(writable: true, url: true)]
    public string $query = '';

    #[LiveProp(url: true)]
    public int $page = 1;

    public function __construct(
        private UserProfileRepository $userRepository,
        private PaginatorInterface $paginator,
    ) {
    }

    #[LiveListener('courseUserSearchUpdated')]
    public function updateSearch(#[LiveArg] string $query): void
    {
        $this->query = $query;
        $this->page = 1;
    }

    /**
     * @return SlidingPagination<int, UserProfile>
     */
    public function getUsers(): SlidingPagination
    {
        $builder = $this->userRepository->createQueryBuilder('up')
            ->leftJoin('up.user', 'u')
            ->orderBy('up.id', 'DESC');

        if ('' !== trim($this->query)) {
            $builder->andWhere(
                $builder->expr()->orX(
                    'up.firstName LIKE :query',
                    'up.lastName LIKE :query',
                    'up.username LIKE :query',
                    'u.email LIKE :query'
                )
            )->setParameter('query', '%'.$this->query.'%');
        }

        $pagination = $this->paginator->paginate($builder->getQuery(), max(1, $this->page), 10);
        if (!$pagination instanceof SlidingPagination) {
            throw new \LogicException('Expected a sliding pagination for the users list.');
        }
        $pagination->setUsedRoute('admin_user_list');
        $pagination->setParam('query', '' === $this->query ? null : $this->query);

        return $pagination;
    }
}

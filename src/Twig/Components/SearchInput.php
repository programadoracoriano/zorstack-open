<?php

namespace App\Twig\Components;

use App\Security\Voter\UserAuthVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('SearchInput')]
#[IsGranted(UserAuthVoter::VIEW)]
class SearchInput
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    #[LiveProp(writable: true, onUpdated: 'searchUpdated', url: true)]
    public string $query = '';

    #[LiveProp]
    public ?string $courseId = null;

    public function searchUpdated(): void
    {
        $this->emit('coursePostSearchUpdated', ['query' => $this->query, 'courseId' => $this->courseId], 'PostTable');
    }
}

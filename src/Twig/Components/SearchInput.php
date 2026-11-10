<?php

namespace App\Twig\Components;

use App\Security\Voter\UserAuthVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\Component\HttpFoundation\RequestStack;

#[AsLiveComponent('Inputs:SearchInput', template: 'components/inputs/search_input.html.twig')]
#[IsGranted(UserAuthVoter::VIEW)]
class SearchInput
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public string $context = 'default';

    #[LiveProp(writable: true, onUpdated: 'searchUpdated', url: true)]
    public string $query = '';

    #[LiveProp]
    public ?string $courseId = null;

    public function searchUpdated(): void
    {

        if ($this->context === 'user') {
            $this->emit('courseUserSearchUpdated', ['query' => $this->query], 'UserTable');
        } elseif ($this->context === 'post') {
            $this->emit('coursePostSearchUpdated', ['query' => $this->query, 'courseId' => $this->courseId], 'PostTable');
        }
    }
}

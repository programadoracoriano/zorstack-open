<?php

namespace App\Dto\User;

use App\Enum\UserRoleEnum;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(
    entityClass: User::class,
    fields: ['email'],
    errorPath: 'email',
    message: 'user.email.unique'
)]
class UserCreateInput
{
    #[Assert\NotBlank(message: 'user.email.not_blank')]
    #[Assert\Email(message: 'user.email.invalid')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'user.password.not_blank')]
    #[Assert\Length(
        min: 8,
        minMessage: 'user.password.min_length',
        max:32,
        maxMessage: 'user.password.max_length'
    )]
    public ?string $password = null;

    #[Assert\NotBlank(message: 'user.role.not_blank')]
    #[Assert\Choice(
        choices: [UserRoleEnum::ADMIN, UserRoleEnum::USER, UserRoleEnum::EDITOR, UserRoleEnum::STAFF],
        message: 'user.role.invalid'
    )]
    public ?UserRoleEnum $role = null;

    #[Assert\NotBlank(message: 'user.first_name.not_blank')]
    public ?string $firstName = null;

    #[Assert\NotBlank(message: 'user.last_name.not_blank')]
    public ?string $lastName = null;

    #[Assert\NotBlank(message: 'user.username.not_blank')]
    public ?string $username = null;
}

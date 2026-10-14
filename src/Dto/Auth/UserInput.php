<?php

namespace App\Dto\Auth;
use Symfony\Component\Validator\Constraints as Assert;

class UserInput {

    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';
    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 32)]
    public string $password = '';
}

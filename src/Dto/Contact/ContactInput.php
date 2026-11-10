<?php

namespace App\Dto\Contact;

use Symfony\Component\Validator\Constraints as Assert;

class ContactInput
{
    #[Assert\NotBlank(message: 'public.contact.nameRequired')]
    #[Assert\Length(min: 2, max: 100)]
    public string $name = '';

    #[Assert\NotBlank(message: 'public.contact.emailRequired')]
    #[Assert\Email(message: 'public.contact.emailInvalid')]
    public string $email = '';

    #[Assert\NotBlank(message: 'public.contact.subjectRequired')]
    #[Assert\Length(min: 3, max: 150)]
    public string $subject = '';

    #[Assert\NotBlank(message: 'public.contact.messageRequired')]
    #[Assert\Length(min: 10, max: 5000)]
    public string $message = '';
}

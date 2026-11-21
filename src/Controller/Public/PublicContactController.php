<?php

namespace App\Controller\Public;

use App\Dto\Contact\ContactInput;
use App\Form\Public\ContactType;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class PublicContactController extends AbstractController
{
    #[Route('/contact', name: 'public_contact', methods: ['GET', 'POST'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function contact(
        Request $request,
        MailerInterface $mailer,
        TranslatorInterface $translator,
    ): Response {
        $contactInput = new ContactInput();
        $form = $this->createForm(ContactType::class, $contactInput);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = (new TemplatedEmail())
                ->from(new Address('no-reply@zorstack.com', 'Zorstack Platform'))
                ->to(new Address('contact@zorstack.com', 'Zorstack Support'))
                ->replyTo(new Address($contactInput->email, $contactInput->name))
                ->subject('[Zorstack Contact] '.$contactInput->subject)
                ->htmlTemplate('emails/contact.html.twig')
                ->context([
                    'contact' => $contactInput,
                    'sentAt' => new \DateTimeImmutable(),
                ]);

            $mailer->send($email);

            $this->addFlash('success', $translator->trans('public.contact.successMessage', [], 'messages'));

            return $this->redirectToRoute('public_contact');
        }

        return $this->render('public/contact.html.twig', [
            'form' => $form,
        ]);
    }
}

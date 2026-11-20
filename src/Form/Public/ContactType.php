<?php

namespace App\Form\Public;

use App\Dto\Contact\ContactInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use VuillaumeAgency\TurnstileBundle\Type\TurnstileType;

/**
 * @extends AbstractType<ContactInput>
 */
class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'public.contact.name',
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'public.contact.namePlaceholder',
                    'autocomplete' => 'name',
                    'class' => 'w-full rounded-lg border border-cream-border bg-cream-card px-4 py-3 text-stone-900 shadow-sm transition-colors focus:border-rose-700 focus:ring-2 focus:ring-rose-700 focus:outline-none',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'public.contact.email',
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'public.contact.emailPlaceholder',
                    'autocomplete' => 'email',
                    'class' => 'w-full rounded-lg border border-cream-border bg-cream-card px-4 py-3 text-stone-900 shadow-sm transition-colors focus:border-rose-700 focus:ring-2 focus:ring-rose-700 focus:outline-none',
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => 'public.contact.subject',
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'public.contact.subjectPlaceholder',
                    'class' => 'w-full rounded-lg border border-cream-border bg-cream-card px-4 py-3 text-stone-900 shadow-sm transition-colors focus:border-rose-700 focus:ring-2 focus:ring-rose-700 focus:outline-none',
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'public.contact.message',
                'empty_data' => '',
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'public.contact.messagePlaceholder',
                    'class' => 'w-full resize-y rounded-lg border border-cream-border bg-cream-card px-4 py-3 text-stone-900 shadow-sm transition-colors focus:border-rose-700 focus:ring-2 focus:ring-rose-700 focus:outline-none',
                ],
            ])
            ->add('captcha', TurnstileType::class, [
                'label' => false,
                'attr' => [
                    'class' => 'cf-turnstile',
                    'data-action' => 'contact',
                    'data-theme' => 'light',
                ],
                'missing_response_message' => 'public.contact.turnstileMissing',
                'verification_failed_message' => 'public.contact.turnstileFailed',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContactInput::class,
        ]);
    }
}

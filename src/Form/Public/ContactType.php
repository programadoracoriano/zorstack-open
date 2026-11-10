<?php

namespace App\Form\Public;

use App\Dto\Contact\ContactInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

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
                    'class' => 'w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-gray-900',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'public.contact.email',
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'public.contact.emailPlaceholder',
                    'autocomplete' => 'email',
                    'class' => 'w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-gray-900',
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => 'public.contact.subject',
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'public.contact.subjectPlaceholder',
                    'class' => 'w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-gray-900',
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'public.contact.message',
                'empty_data' => '',
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'public.contact.messagePlaceholder',
                    'class' => 'w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-gray-900 resize-y',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContactInput::class,
        ]);
    }
}

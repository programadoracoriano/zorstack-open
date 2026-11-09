<?php

namespace App\Form\User;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractType<array<string, mixed>>
 */
/**
 * @extends AbstractType<array<string, mixed>>
 */
class TwoFactorDisableType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('code', TextType::class, [
                'label' => 'Authentication code',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Disable 2FA',
            ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}

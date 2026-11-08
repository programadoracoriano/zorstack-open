<?php

namespace App\Form\Admin;

use App\Dto\Admin\User\UserCreateInput;
use App\Enum\UserRoleEnum;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<UserCreateInput>
 */
class UserCreateType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class)
            ->add('lastName', TextType::class)
            ->add('username', TextType::class)
            ->add('role', ChoiceType::class, [
            'choices' => [
                $this->translator->trans('admin.role.admin') => UserRoleEnum::ADMIN,
                $this->translator->trans('admin.role.user') => UserRoleEnum::USER,
                $this->translator->trans('admin.role.editor') => UserRoleEnum::EDITOR,
                $this->translator->trans('admin.role.staff') => UserRoleEnum::STAFF,
            ],
            ])
            ->add('email', EmailType::class, [
                'invalid_message' => 'E-mail inválido',
            ])
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'As passwords não coincidem.',
                'required' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserCreateInput::class,
        ]);
    }
}

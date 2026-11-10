<?php

namespace App\Form\User;

use App\Dto\User\UserEditInput;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use App\Enum\UserRoleEnum;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<UserEditInput>
 */
class UserEditType extends AbstractType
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
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserEditInput::class,
        ]);
    }
}

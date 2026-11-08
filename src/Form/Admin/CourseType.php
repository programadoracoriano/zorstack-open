<?php

namespace App\Form\Admin;

use App\Dto\Admin\Course\CourseInput;
use App\Enum\CourseLevelEnum;
use App\Entity\PostCategory;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<CourseInput>
 */
class CourseType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'required' => true,
            ])
            ->add('level', ChoiceType::class, [
            'choices' => [
                $this->translator->trans('common.beginner') => CourseLevelEnum::BEGINNER,
                $this->translator->trans('common.intermediate') => CourseLevelEnum::INTERMEDIATE,
                $this->translator->trans('common.advanced') => CourseLevelEnum::ADVANCED,
            ],
            ])
            ->add('slug', TextType::class, [
                'required' => true,
            ])
            ->add('published', CheckboxType::class, [
                'required' => false,
            ])
            ->add('metaTitle', TextType::class, [
                'required' => false,
            ])
            ->add('metaDescription', TextareaType::class, [
                'required' => false,
                'attr' => [
                    'rows' => 5,
                ]
            ])
            ->add('category', EntityType::class, [
                'class' => PostCategory::class,
                'choice_label' => 'name',
                'label' => 'common.category',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CourseInput::class,
        ]);
    }
}

<?php

namespace App\Form\Course;

use App\Dto\Course\CourseInput;
use App\Entity\PostCategory;
use App\Enum\CourseLevelEnum;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<CourseInput>
 */
class CourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'required' => true,
            ])
            ->add('level', ChoiceType::class, [
                'choices' => CourseLevelEnum::cases(),
                'choice_label' => static fn (CourseLevelEnum $choice): string => 'level.' . strtolower($choice->name),
                'choice_value' => static fn (?CourseLevelEnum $choice): ?string => $choice?->name,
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
                ],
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

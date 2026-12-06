<?php

namespace App\Form\Post;

use App\Dto\Post\PostInput;
use App\Entity\PostCategory;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichImageType;

/**
 * @extends AbstractType<PostInput>
 */
class PostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)
            ->add('category', EntityType::class, [
                'class' => PostCategory::class,
                'choice_label' => 'name',
                'label' => 'common.category',
            ])
            ->add('imageFile', VichImageType::class, [
                'required' => false,
                'allow_delete' => true,
                'download_uri' => true,
                'mapped' => false,
            ])
            ->add('body', TextareaType::class, [
                'attr' => [
                    'class' => 'editor-tinymce',
                ],
            ])
            ->add('publishedAt', DateTimeType::class, [
                'required' => false,
            ])
            ->add('now', CheckboxType::class)
            ->add('metaTitle', TextType::class)
            ->add('metaDescription', TextAreaType::class, [
                'required' => false,
                'attr' => [
                    'rows' => 5,
                ],
            ])
            ->add('slug', TextType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PostInput::class,
        ]);
    }
}

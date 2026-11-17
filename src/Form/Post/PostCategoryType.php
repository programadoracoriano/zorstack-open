<?php

namespace App\Form\Post;

use App\Dto\Post\PostCategoryInput;
use App\Entity\PostCategory;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<PostCategoryInput>
 */
class PostCategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currentCategoryId = $options['current_category_id'] ?? null;
        $builder
            ->add('name', TextType::class, [
                'required' => true,
            ])
            ->add('slug', TextType::class, [
                'required' => true,
            ])
            ->add('parent', EntityType::class, [
                'class' => PostCategory::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Nenhuma (Categoria Principal)',
                'query_builder' => function (EntityRepository $er) use ($currentCategoryId) {
                    $qb = $er->createQueryBuilder('c');

                    if ($currentCategoryId) {
                        $qb->where('c.id != :currentId')
                            ->setParameter('currentId', $currentCategoryId);
                    }

                    return $qb->orderBy('c.name', 'ASC');
                },
                'choice_attr' => fn () => ['class' => 'bg-cream-card text-ink checked:bg-rose-700 checked:text-white'],
            ]);
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PostCategoryInput::class,
            'current_category_id' => null,
        ]);
    }
}

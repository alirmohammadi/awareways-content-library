<?php

namespace App\Form;

use App\Entity\Question;
use App\Entity\Category;
use App\Entity\Tag;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

/**
 * Form type for filtering questions.
 */
class QuestionFilterType extends AbstractType
{
    /**
     * Build the form.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('search', TextType::class, [
                'label' => 'Search',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Search by question text',
                    'class' => 'form-control',
                ],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Category',
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'All Categories',
                'required' => false,
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('tag', EntityType::class, [
                'label' => 'Tag',
                'class' => Tag::class,
                'choice_label' => 'name',
                'placeholder' => 'All Tags',
                'required' => false,
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => array_merge(['All Types' => ''], Question::TYPES),
                'required' => false,
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('difficulty', ChoiceType::class, [
                'label' => 'Difficulty',
                'choices' => [
                    'All Levels' => '',
                    'Very Easy (1)' => 1,
                    'Easy (2)' => 2,
                    'Medium (3)' => 3,
                    'Hard (4)' => 4,
                    'Very Hard (5)' => 5,
                ],
                'required' => false,
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('sort', ChoiceType::class, [
                'label' => 'Sort By',
                'required' => false,
                'choices' => [
                    'Newest First' => 'created_desc',
                    'Oldest First' => 'created_asc',
                    'Difficulty (Low to High)' => 'difficulty_asc',
                    'Difficulty (High to Low)' => 'difficulty_desc',
                ],
                'data' => 'created_desc',
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('filter', SubmitType::class, [
                'label' => 'Filter',
                'attr' => [
                    'class' => 'btn btn-primary',
                ],
            ]);
    }

    /**
     * Configure options.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }

    /**
     * Get the prefix for form name.
     */
    public function getBlockPrefix(): string
    {
        return '';
    }
}
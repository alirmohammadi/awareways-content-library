<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

/**
 * Form type for filtering quizzes.
 */
class QuizFilterType extends AbstractType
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
                    'placeholder' => 'Search by title or description',
                    'class' => 'form-control',
                ],
            ])
            ->add('published', ChoiceType::class, [
                'label' => 'Status',
                'required' => false,
                'choices' => [
                    'All' => '',
                    'Published' => 'published',
                    'Draft' => 'draft',
                ],
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('sort', ChoiceType::class, [
                'label' => 'Sort By',
                'required' => false,
                'choices' => [
                    'Title (A-Z)' => 'title_asc',
                    'Title (Z-A)' => 'title_desc',
                    'Newest First' => 'created_desc',
                    'Oldest First' => 'created_asc',
                ],
                'data' => 'title_asc',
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
<?php

namespace App\Form;

use App\Entity\Quiz;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Range;

/**
 * Form type for creating and editing quizzes.
 */
class QuizType extends AbstractType
{
    /**
     * Build the form.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
                'attr' => [
                    'placeholder' => 'Enter quiz title',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a title']),
                    new Length([
                        'min' => 3,
                        'max' => 255,
                        'minMessage' => 'Title must be at least {{ limit }} characters long',
                        'maxMessage' => 'Title cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Enter quiz description',
                    'class' => 'form-control',
                    'rows' => 5,
                ],
            ])
            ->add('version', TextType::class, [
                'label' => 'Version',
                'attr' => [
                    'placeholder' => 'e.g., 1.0.0',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a version']),
                    new Regex([
                        'pattern' => '/^\d+\.\d+\.\d+$/',
                        'message' => 'Version must be in format X.Y.Z (e.g., 1.0.0)',
                    ]),
                ],
            ])
            ->add('timeLimit', IntegerType::class, [
                'label' => 'Time Limit (minutes)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Enter time limit in minutes',
                    'class' => 'form-control',
                    'min' => 0,
                ],
                'constraints' => [
                    new Range([
                        'min' => 0,
                        'minMessage' => 'Time limit cannot be negative',
                    ]),
                ],
            ])
            ->add('passingScore', IntegerType::class, [
                'label' => 'Passing Score (%)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Enter passing score percentage',
                    'class' => 'form-control',
                    'min' => 0,
                    'max' => 100,
                ],
                'constraints' => [
                    new Range([
                        'min' => 0,
                        'max' => 100,
                        'minMessage' => 'Passing score cannot be less than {{ limit }}%',
                        'maxMessage' => 'Passing score cannot be more than {{ limit }}%',
                    ]),
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Published',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input',
                ],
                'label_attr' => [
                    'class' => 'form-check-label',
                ],
            ]);
    }

    /**
     * Configure options.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Quiz::class,
        ]);
    }
}
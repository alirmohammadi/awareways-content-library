<?php

namespace App\Form;

use App\Entity\Question;
use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/**
 * Form type for creating and editing questions.
 */
class QuestionType extends AbstractType
{
    /**
     * Build the form.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('text', TextareaType::class, [
                'label' => 'Question Text',
                'attr' => [
                    'placeholder' => 'Enter the question text',
                    'class' => 'form-control',
                    'rows' => 4,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter the question text']),
                    new Length([
                        'min' => 5,
                        'minMessage' => 'Question text must be at least {{ limit }} characters long',
                    ]),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Question Type',
                'choices' => Question::TYPES,
                'attr' => [
                    'class' => 'form-select',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select a question type']),
                ],
            ])
            ->add('difficulty', ChoiceType::class, [
                'label' => 'Difficulty Level',
                'choices' => [
                    'Very Easy (1)' => 1,
                    'Easy (2)' => 2,
                    'Medium (3)' => 3,
                    'Hard (4)' => 4,
                    'Very Hard (5)' => 5,
                ],
                'attr' => [
                    'class' => 'form-select',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select a difficulty level']),
                ],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Category',
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Select a category (optional)',
                'required' => false,
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('tagsString', TextType::class, [
                'label' => 'Tags',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Enter tags separated by commas',
                    'class' => 'form-control',
                ],
            ])
            ->add('explanation', TextareaType::class, [
                'label' => 'Explanation',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Enter an explanation for the answer (optional)',
                    'class' => 'form-control',
                    'rows' => 3,
                ],
            ]);
        
        // Add dynamic fields based on question type
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
            $question = $event->getData();
            $form = $event->getForm();
            
            // Default empty options and correct answer
            $options = [];
            $correctAnswer = [];
            
            // If editing an existing question, get its options and correct answer
            if ($question && $question->getId()) {
                $options = $question->getOptions();
                $correctAnswer = $question->getCorrectAnswer();
            }
            
            // Add options field based on question type
            $questionType = $question ? $question->getType() : null;
            
            switch ($questionType) {
                case Question::TYPE_MULTIPLE_CHOICE:
                    $form->add('options', CollectionType::class, [
                        'label' => 'Options',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                        'data' => $options,
                    ]);
                    
                    $form->add('correctAnswer', ChoiceType::class, [
                        'label' => 'Correct Answers',
                        'choices' => array_combine(range(0, count($options) - 1), range(0, count($options) - 1)),
                        'choice_label' => function ($value) use ($options) {
                            return isset($options[$value]) ? $options[$value] : '';
                        },
                        'multiple' => true,
                        'expanded' => true,
                        'mapped' => false,
                        'data' => $correctAnswer,
                    ]);
                    break;
                    
                case Question::TYPE_SINGLE_CHOICE:
                    $form->add('options', CollectionType::class, [
                        'label' => 'Options',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                        'data' => $options,
                    ]);
                    
                    $form->add('correctAnswer', ChoiceType::class, [
                        'label' => 'Correct Answer',
                        'choices' => array_combine(range(0, count($options) - 1), range(0, count($options) - 1)),
                        'choice_label' => function ($value) use ($options) {
                            return isset($options[$value]) ? $options[$value] : '';
                        },
                        'multiple' => false,
                        'expanded' => true,
                        'mapped' => false,
                        'data' => isset($correctAnswer[0]) ? $correctAnswer[0] : null,
                    ]);
                    break;
                    
                case Question::TYPE_TRUE_FALSE:
                    $form->add('correctAnswer', ChoiceType::class, [
                        'label' => 'Correct Answer',
                        'choices' => [
                            'True' => 'true',
                            'False' => 'false',
                        ],
                        'multiple' => false,
                        'expanded' => true,
                        'mapped' => false,
                        'data' => isset($correctAnswer[0]) ? $correctAnswer[0] : null,
                    ]);
                    break;
                    
                case Question::TYPE_DRAG_DROP:
                    $form->add('topics', CollectionType::class, [
                        'label' => 'Topics',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                        'data' => isset($options['topics']) ? $options['topics'] : [],
                    ]);
                    
                    $form->add('terms', CollectionType::class, [
                        'label' => 'Terms',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                        'data' => isset($options['terms']) ? array_column($options['terms'], 'term') : [],
                    ]);
                    
                    // For drag & drop, we'll handle the correct answers in the controller
                    break;
            }
        });
        
        // Update fields when question type changes
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) {
            $data = $event->getData();
            $form = $event->getForm();
            
            if (!isset($data['type'])) {
                return;
            }
            
            $questionType = $data['type'];
            $options = isset($data['options']) ? $data['options'] : [];
            
            switch ($questionType) {
                case Question::TYPE_MULTIPLE_CHOICE:
                case Question::TYPE_SINGLE_CHOICE:
                    $form->add('options', CollectionType::class, [
                        'label' => 'Options',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                    ]);
                    
                    $form->add('correctAnswer', ChoiceType::class, [
                        'label' => $questionType === Question::TYPE_MULTIPLE_CHOICE ? 'Correct Answers' : 'Correct Answer',
                        'choices' => array_combine(range(0, count($options) - 1), range(0, count($options) - 1)),
                        'choice_label' => function ($value) use ($options) {
                            return isset($options[$value]) ? $options[$value] : '';
                        },
                        'multiple' => $questionType === Question::TYPE_MULTIPLE_CHOICE,
                        'expanded' => true,
                        'mapped' => false,
                    ]);
                    break;
                    
                case Question::TYPE_TRUE_FALSE:
                    $form->add('correctAnswer', ChoiceType::class, [
                        'label' => 'Correct Answer',
                        'choices' => [
                            'True' => 'true',
                            'False' => 'false',
                        ],
                        'multiple' => false,
                        'expanded' => true,
                        'mapped' => false,
                    ]);
                    break;
                    
                case Question::TYPE_DRAG_DROP:
                    $form->add('topics', CollectionType::class, [
                        'label' => 'Topics',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                    ]);
                    
                    $form->add('terms', CollectionType::class, [
                        'label' => 'Terms',
                        'entry_type' => TextType::class,
                        'entry_options' => [
                            'attr' => ['class' => 'form-control'],
                        ],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                        'mapped' => false,
                    ]);
                    break;
            }
        });
    }

    /**
     * Configure options.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Question::class,
        ]);
    }
}
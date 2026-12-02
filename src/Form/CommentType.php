<?php

namespace App\Form;

use App\Entity\Comment;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class CommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => 'Votre réponse',
                'attr' => ['rows' => 4, 'placeholder' => 'Partagez votre avis, restez courtois…'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Le message ne peut pas être vide.'),
                    new Assert\Length(min: 2, max: 5000, minMessage: 'Le message doit faire au moins {{ limit }} caractères.', maxMessage: 'Le message ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            // Id of the comment being answered (empty = answer to the topic itself).
            // Resolved and checked in the controller.
            ->add('parent', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Comment::class,
        ]);
    }
}

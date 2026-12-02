<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Topic;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class TopicType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'attr' => ['placeholder' => 'Un titre clair et accrocheur', 'maxlength' => 180],
                'constraints' => [
                    new Assert\NotBlank(message: 'Le titre est obligatoire.'),
                    new Assert\Length(min: 5, max: 180, minMessage: 'Le titre doit faire au moins {{ limit }} caractères.', maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Category::class,
                'placeholder' => 'Choisir une catégorie…',
                'query_builder' => fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder('c')
                    ->addSelect('p')
                    ->addSelect('COALESCE(p.name, c.name) AS HIDDEN grp')
                    ->addSelect('CASE WHEN p.id IS NULL THEN 0 ELSE 1 END AS HIDDEN isChild')
                    ->leftJoin('c.parent', 'p')
                    ->orderBy('grp', 'ASC')
                    ->addOrderBy('isChild', 'ASC')
                    ->addOrderBy('c.name', 'ASC'),
                'group_by' => fn (Category $category): string => $category->getParent()?->getName() ?? (string) $category->getName(),
                'choice_label' => fn (Category $category): string => $category->getParent() ? (string) $category->getName() : $category->getName().' (général)',
                'constraints' => [new Assert\NotNull(message: 'Choisissez une catégorie.')],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu',
                'attr' => ['rows' => 8, 'placeholder' => 'Développez votre sujet, posez votre question…'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Le contenu est obligatoire.'),
                    new Assert\Length(min: 10, minMessage: 'Le contenu doit faire au moins {{ limit }} caractères.'),
                ],
            ])
            ->add('picture', UrlType::class, [
                'label' => 'Image (URL)',
                'required' => false,
                'default_protocol' => 'https',
                'help' => 'Optionnel : lien vers une image (https://…).',
                'attr' => ['placeholder' => 'https://exemple.com/image.jpg'],
                'constraints' => [
                    new Assert\Url(message: 'Cette URL n’est pas valide.', requireTld: true),
                    new Assert\Length(max: 255),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Topic::class,
        ]);
    }
}

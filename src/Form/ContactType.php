<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email as EmailConstraint;

class ContactType extends AbstractType
{
    /**
     * Build the contact form fields.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'contact.title_field',
            ])
            ->add('email', EmailType::class, [
                'label' => 'contact.email',
                'constraints' => [new EmailConstraint()],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'contact.content',
            ])
            ->add('attachments', FileType::class, [
                'label' => 'contact.attachments',
                'required' => false,
                'multiple' => true,
                'mapped' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'contact.submit',
            ]);
    }

    /**
     * Configure the contact form options.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}


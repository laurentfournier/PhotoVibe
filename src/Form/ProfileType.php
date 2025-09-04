<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fName', TextType::class, [
                'label' => 'user.first_name',
            ])
            ->add('lName', TextType::class, [
                'label' => 'user.last_name',
            ])
            ->add('email', EmailType::class, [
                'label' => 'user.email',
            ])
            ->add('addressLine1', TextType::class, [
                'label' => 'user.address_line1',
                'required' => false,
            ])
            ->add('addressLine2', TextType::class, [
                'label' => 'user.address_line2',
                'required' => false,
            ])
            ->add('city', TextType::class, [
                'label' => 'user.city',
                'required' => false,
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'user.postal_code',
                'required' => false,
            ])
            ->add('country', TextType::class, [
                'label' => 'user.country',
                'required' => false,
            ])
            ->add('currentPassword', PasswordType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'form.current_password',
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'form.new_password',
            ])
            ->add('submit', SubmitType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}

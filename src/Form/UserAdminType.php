<?php
namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class UserAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fName', TextType::class, [
                'label' => 'admin.first_name',
            ])
            ->add('lName', TextType::class, [
                'label' => 'admin.last_name',
            ])
            ->add('email', EmailType::class, [
                'label' => 'user.email',
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'form.new_password',
            ])
            ->add('lastConnection', DateTimeType::class, [
                'widget' => 'single_text',
                'disabled' => true,
                'label' => 'user.last_connection',
            ])
            ->add('preferredLocale', TextType::class, [
                'label' => 'user.preferred_locale',
                'required' => false,
            ])
            ->add('preferredTheme', ChoiceType::class, [
                'label' => 'user.preferred_theme',
                'required' => false,
                'choices' => [
                    'theme.light' => 'light',
                    'theme.dark' => 'dark',
                ],
                'choice_translation_domain' => 'messages',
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
            ->add('roles', ChoiceType::class, [
                'choices' => [
                    'role.ROLE_USER' => 'ROLE_USER',
                    'role.ROLE_ARTIST' => 'ROLE_ARTIST',
                    'role.ROLE_MODEL' => 'ROLE_MODEL',
                    'role.ROLE_DONATOR' => 'ROLE_DONATOR',
                    'role.ROLE_ADVISER' => 'ROLE_ADVISER',
                    'role.ROLE_ADMINISTRATOR' => 'ROLE_ADMINISTRATOR',
                ],
                'choice_translation_domain' => 'messages',
                'multiple' => true,
                'expanded' => true,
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

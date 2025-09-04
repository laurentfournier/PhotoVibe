<?php
namespace App\Form;

use App\Entity\Photo;
use App\Entity\Type;
use App\Entity\Location;
use App\Entity\Colorimetry;
use App\Entity\User;
use App\Repository\UserRepository;

use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PhotoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('filePath', HiddenType::class)
            ->add('file', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'admin.file',
            ])
            ->add('type', EntityType::class, [
                'class' => Type::class,
                'choice_label' => 'name',
                'label' => 'admin.type',
            ])
            ->add('location', EntityType::class, [
                'class' => Location::class,
                'choice_label' => 'country',
                'label' => 'admin.location',
            ])
            ->add('city', TextType::class, [
                'required' => false,
                'label' => 'admin.city',
            ])
            ->add('colorimetry', EntityType::class, [
                'class' => Colorimetry::class,
                'choice_label' => 'type',
                'label' => 'admin.colorimetry',
            ])
            ->add('watermarkColor', ChoiceType::class, [
                'choices' => [
                    'admin.watermark_white' => 'white',
                    'admin.watermark_black' => 'black',
                ],
                'label' => 'admin.watermark',
            ])
            ->add('tags', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'admin.tags',
            ])
            ->add('models', EntityType::class, [
                'class' => User::class,
                'choice_label' => function(User $user) {
                    return $user->getFName().' '.$user->getLName();
                },
                'query_builder' => function(UserRepository $ur) {
                    return $ur->createQueryBuilder('u')
                        ->where('u.roles LIKE :role')
                        ->setParameter('role', '%ROLE_MODEL%');
                },
                'multiple' => true,
                'expanded' => true,
                'by_reference' => false,
                'required' => false,
                'label' => 'admin.models',
            ])
            ->add('downloadCount', IntegerType::class, [
                'label' => 'admin.downloads',
            ])
            ->add('uploadDate', DateTimeType::class, [
                'label' => 'admin.uploaded',
            ])
            ->add('submit', SubmitType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Photo::class,
        ]);
    }
}

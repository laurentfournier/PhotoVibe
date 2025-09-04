<?php
namespace App\Form;

use App\Entity\Watermark;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WatermarkType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('white', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'admin.watermark_white',
            ])
            ->add('removeWhite', CheckboxType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'admin.delete',
            ])
            ->add('black', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'admin.watermark_black',
            ])
            ->add('removeBlack', CheckboxType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'admin.delete',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'admin.save',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Watermark::class,
        ]);
    }
}

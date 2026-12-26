<?php

namespace App\Form;

use App\Entity\Project;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b->add('name', null, ['label' => 'Nom', 'empty_data' => ''])
            ->add('description', TextareaType::class, ['required' => false]);
        if ($options['teams'] !== null) {
            $b->add('team', ChoiceType::class, ['choices' => $options['teams'], 'choice_label' => 'name', 'choice_value' => 'id', 'label' => 'Groupe', 'required' => false, 'placeholder' => 'Personnel']);
        }
        if ($options['people'] !== null) {
            $b->add('manager', ChoiceType::class, ['choices' => $options['people'], 'choice_label' => 'name', 'choice_value' => 'id', 'label' => 'Responsable', 'required' => false, 'placeholder' => 'À désigner']);
        }
    }

    public function configureOptions(OptionsResolver $r): void
    {
        $r->setDefaults(['data_class' => Project::class, 'teams' => null, 'people' => null]);
    }
}

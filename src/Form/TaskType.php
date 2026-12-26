<?php

namespace App\Form;

use App\Entity\Task;
use App\Enum\TaskStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b->add('title', null, ['label' => 'Titre', 'empty_data' => ''])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('assignee', ChoiceType::class, ['choices' => $options['people'], 'choice_label' => 'name', 'choice_value' => 'id', 'label' => 'Responsable', 'required' => false, 'placeholder' => 'Personne'])
            ->add('status', EnumType::class, ['class' => TaskStatus::class, 'label' => 'Statut', 'choice_label' => fn (TaskStatus $s) => $s->label()])
            ->add('dueAt', DateTimeType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable', 'label' => 'Échéance', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $r): void
    {
        $r->setDefaults(['data_class' => Task::class, 'people' => []]);
    }
}

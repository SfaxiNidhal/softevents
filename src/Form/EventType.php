<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Event;
use App\Enum\EventStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class EventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $date = ['widget' => 'single_text', 'input' => 'datetime_immutable'];
        $b->add('title', null, ['label' => 'Titre', 'empty_data' => ''])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('location', null, ['label' => 'Lieu', 'required' => false])
            ->add('startAt', DateTimeType::class, $date + ['label' => 'Début'])
            ->add('endAt', DateTimeType::class, $date + ['label' => 'Fin'])
            ->add('status', EnumType::class, ['class' => EventStatus::class, 'label' => 'Statut', 'choice_label' => fn (EventStatus $s) => $s->label()])
            ->add('category', EntityType::class, ['class' => Category::class, 'label' => 'Catégorie', 'required' => false, 'placeholder' => 'Aucune']);
        // Le groupe et le projet proposés se limitent à ceux de l'utilisateur
        if ($options['teams'] !== null) {
            $b->add('team', ChoiceType::class, ['choices' => $options['teams'], 'choice_label' => 'name', 'choice_value' => 'id', 'label' => 'Groupe', 'required' => false, 'placeholder' => 'Personnel']);
        }
        $b->add('project', ChoiceType::class, ['choices' => $options['projects'], 'choice_label' => 'name', 'choice_value' => 'id', 'label' => 'Projet', 'required' => false, 'placeholder' => 'Aucun'])
            ->add('file', FileType::class, ['mapped' => false, 'required' => false, 'label' => 'Pièce jointe (PDF, 2 Mo maximum)',
                'constraints' => [new Assert\File(maxSize: '2M', mimeTypes: ['application/pdf'], mimeTypesMessage: 'Seuls les PDF sont acceptés.')]]);
    }

    public function configureOptions(OptionsResolver $r): void
    {
        $r->setDefaults(['data_class' => Event::class, 'teams' => null, 'projects' => []]);
    }
}

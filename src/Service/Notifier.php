<?php

namespace App\Service;

use App\Entity\Event;
use App\Entity\Task;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/** Tous les e-mails de l'application */
class Notifier
{
    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig,
        private UrlGeneratorInterface $urls,
        private Ics $ics,
        private LoggerInterface $logger,
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%mail_from%')]
        private string $from,
    ) {
    }

    private function url(string $route, array $params = []): string
    {
        return $this->urls->generate($route, $params, UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function send(string $to, string $subject, string $text, string $url, string $label, ?string $ics = null): bool
    {
        $mail = (new Email())->from($this->from)->to($to)->subject($subject)
            ->text($text."\n\n".$label.' : '.$url)
            ->html($this->twig->render('email/base.html.twig', compact('subject', 'text', 'url', 'label')));
        if (null !== $ics) {
            $mail->attach($ics, 'evenement.ics', 'text/calendar');
        }
        try {
            $this->mailer->send($mail);

            return true;
        } catch (TransportExceptionInterface $e) {
            // Une panne du serveur de messagerie ne doit pas bloquer l'application
            $this->logger->error('Envoi impossible : '.$e->getMessage());

            return false;
        }
    }

    public function verification(User $u, string $token): void
    {
        $this->send($u->getEmail(), 'Confirmez votre adresse', "Bonjour {$u->getName()},\nConfirmez votre adresse pour activer votre compte (lien valable 24 h).", $this->url('verify', ['token' => $token]), 'Confirmer');
    }

    public function passwordReset(User $u, string $token): void
    {
        $this->send($u->getEmail(), 'Nouveau mot de passe', "Bonjour {$u->getName()},\nChoisissez un nouveau mot de passe (lien valable 1 h). Ignorez ce message si vous n'avez rien demandé.", $this->url('password_reset', ['token' => $token]), 'Choisir un mot de passe');
    }

    public function invitation(string $email, string $team, string $by, string $token): void
    {
        $this->send($email, "Invitation au groupe $team", "$by vous invite à rejoindre le groupe « $team » (lien valable 7 jours).\nCréez un compte avec cette adresse si besoin.", $this->url('invitation_accept', ['token' => $token]), 'Voir l\'invitation');
    }

    public function eventInvitation(Event $e, User $u): void
    {
        $this->send($u->getEmail(), 'Invitation : '.$e->title, sprintf("Bonjour %s,\nVous êtes invité à « %s » le %s.", $u->getName(), $e->title, $e->startAt->format('d/m/Y à H:i')), $this->url('event_show', ['id' => $e->getId()]), 'Répondre', $this->ics->render([$e]));
    }

    public function eventChanged(Event $e, User $u): void
    {
        $this->send($u->getEmail(), 'Mise à jour : '.$e->title, sprintf("« %s » : %s, le %s.", $e->title, $e->status->label(), $e->startAt->format('d/m/Y à H:i')), $this->url('event_show', ['id' => $e->getId()]), 'Voir', $this->ics->render([$e]));
    }

    public function taskAssigned(Task $t): void
    {
        $this->send($t->assignee->getEmail(), 'Nouvelle tâche : '.$t->title, sprintf("Bonjour %s,\nLa tâche « %s » vous est confiée%s.", $t->assignee->getName(), $t->title, $t->dueAt ? ', à terminer avant le '.$t->dueAt->format('d/m/Y à H:i') : ''), $this->url('task_show', ['id' => $t->getId()]), 'Ouvrir la tâche');
    }

    public function eventReminder(Event $e, User $u): bool
    {
        return $this->send($u->getEmail(), 'Rappel : '.$e->title, sprintf('« %s » commence le %s.', $e->title, $e->startAt->format('d/m/Y à H:i')), $this->url('event_show', ['id' => $e->getId()]), 'Voir', $this->ics->render([$e]));
    }

    public function taskReminder(Task $t): bool
    {
        return $this->send($t->assignee->getEmail(), 'Échéance proche : '.$t->title, sprintf('La tâche « %s » est à terminer avant le %s.', $t->title, $t->dueAt->format('d/m/Y à H:i')), $this->url('task_show', ['id' => $t->getId()]), 'Ouvrir la tâche');
    }
}

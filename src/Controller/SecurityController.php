<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\Types;
use App\Service\Notifier;
use App\Service\Tokens;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends BaseController
{
    private const SENT = 'Si cette adresse peut être utilisée, un e-mail vient de vous être envoyé.';

    public function __construct(private EntityManagerInterface $em, private Tokens $tokens, private Notifier $notifier, private UserPasswordHasherInterface $hasher) {}

    #[Route('/login', name: 'login')]
    public function login(AuthenticationUtils $auth): Response
    {
        return $this->render('security/login.html.twig', ['email' => $auth->getLastUsername(), 'error' => $auth->getLastAuthenticationError()]);
    }

    #[Route('/logout', name: 'logout')]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par le pare-feu.');
    }

    private function allowed(Request $request, RateLimiterFactory $emailForm): bool
    {
        return $emailForm->create($request->getClientIp())->consume()->isAccepted();
    }

    #[Route('/register', name: 'register')]
    public function register(Request $request, RateLimiterFactory $emailFormLimiter): Response
    {
        $user = new User();
        // Groupe « Registration » : l'unicité n'est pas validée ici, elle révélerait quelles adresses ont un compte
        $form = $this->createFormBuilder($user, ['validation_groups' => ['Registration']])
            ->add('name', null, ['label' => 'Nom', 'empty_data' => '', 'constraints' => [new \Symfony\Component\Validator\Constraints\NotBlank(groups: ['Registration']), new \Symfony\Component\Validator\Constraints\Length(max: 100, groups: ['Registration'])]])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'empty_data' => '', 'constraints' => [new \Symfony\Component\Validator\Constraints\NotBlank(groups: ['Registration']), new \Symfony\Component\Validator\Constraints\Email(groups: ['Registration']), new \Symfony\Component\Validator\Constraints\Length(max: 180, groups: ['Registration'])]])
            ->add('password', \Symfony\Component\Form\Extension\Core\Type\RepeatedType::class, [
                'type' => \Symfony\Component\Form\Extension\Core\Type\PasswordType::class, 'mapped' => false,
                'invalid_message' => 'Les deux mots de passe diffèrent.',
                'first_options' => ['label' => 'Mot de passe (12 caractères minimum)'], 'second_options' => ['label' => 'Confirmation'],
                'constraints' => [new \Symfony\Component\Validator\Constraints\NotBlank(groups: ['Registration']), new \Symfony\Component\Validator\Constraints\Length(min: 12, max: 4096, groups: ['Registration'])],
            ])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->allowed($request, $emailFormLimiter)) {
                $this->addFlash('error', 'Trop de demandes : réessayez plus tard.');
            } else {
                $existing = $this->em->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
                if (!$existing) {
                    $user->setPassword($this->hasher->hashPassword($user, $form->get('password')->getData()));
                    $this->em->persist($user);
                    $this->em->flush();
                    $this->notifier->verification($user, $this->tokens->issue($user, 'verify', '+24 hours'));
                }
                $this->addFlash('success', self::SENT);

                return $this->redirectToRoute('login');
            }
        }

        return $this->render('security/register.html.twig', ['form' => $form]);
    }

    #[Route('/verify/{token}', name: 'verify')]
    public function verify(string $token): Response
    {
        if (!$user = $this->tokens->find($token, 'verify')) {
            $this->addFlash('error', 'Lien invalide ou expiré.');
        } else {
            $user->verified = true;
            $this->tokens->consume($user);
            $this->em->flush();
            $this->addFlash('success', 'Adresse confirmée : vous pouvez vous connecter.');
        }

        return $this->redirectToRoute('login');
    }

    #[Route('/password/forgot', name: 'password_forgot')]
    public function forgot(Request $request, RateLimiterFactory $emailFormLimiter): Response
    {
        $form = $this->createFormBuilder()->add('email', EmailType::class, ['label' => 'E-mail'])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->allowed($request, $emailFormLimiter)) {
            $user = $this->em->getRepository(User::class)->findOneBy(['email' => mb_strtolower((string) $form->get('email')->getData())]);
            if ($user && $user->active) {
                $this->notifier->passwordReset($user, $this->tokens->issue($user, 'reset', '+1 hour'));
            }
            $this->addFlash('success', self::SENT);

            return $this->redirectToRoute('login');
        }

        return $this->render('security/forgot.html.twig', ['form' => $form]);
    }

    #[Route('/password/reset/{token}', name: 'password_reset')]
    public function reset(string $token, Request $request): Response
    {
        if (!$user = $this->tokens->find($token, 'reset')) {
            $this->addFlash('error', 'Lien invalide ou expiré.');

            return $this->redirectToRoute('password_forgot');
        }
        $form = $this->createFormBuilder()->add('password', ...Types::newPassword())->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($this->hasher->hashPassword($user, $form->get('password')->getData()));
            $user->verified = true; // le lien prouve l'accès à la boîte mail
            $this->tokens->consume($user);
            $this->em->flush();
            $this->addFlash('success', 'Mot de passe modifié.');

            return $this->redirectToRoute('login');
        }

        return $this->render('security/reset.html.twig', ['form' => $form]);
    }
}

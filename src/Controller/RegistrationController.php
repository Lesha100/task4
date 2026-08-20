<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserStatus;
use App\Form\RegistrationType;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use App\Message\SendVerificationEmailMessage;
use Symfony\Component\Messenger\MessageBusInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $userRepository,
        MessageBusInterface $messageBus,
    ): Response {
        $form = $this->createForm(RegistrationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $name = trim((string) $form->get('name')->getData());
            $email = mb_strtolower(
                trim((string) $form->get('email')->getData())
            );
            $plainPassword = (string) $form->get('plainPassword')->getData();

            if ($plainPassword === '') {
                $form->get('plainPassword')->addError(
                    new FormError('Password cannot be empty.')
                );

                return $this->render('registration/register.html.twig', [
                    'registration_form' => $form,
                ]);
            }

            $user = new User();

            $user
                ->setName($name)
                ->setEmail($email)
                ->setStatus(UserStatus::UNVERIFIED)
                ->setEmailVerificationToken(
                    bin2hex(random_bytes(32))
                );

            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $plainPassword
                )
            );

            $entityManager->persist($user);

            try {
                $entityManager->flush();
            } catch (UniqueConstraintViolationException) {
                $form->get('email')->addError(
                    new FormError(
                        'A user with this email already exists.'
                    )
                );

                return $this->render(
                    'registration/register.html.twig',
                    [
                        'registration_form' => $form,
                    ]
                );
            }

            $messageBus->dispatch(
                new SendVerificationEmailMessage(
                    $user->getId()
                )
            );

            $this->addFlash(
                'success',
                'Registration successful. Please check your email to confirm your account.'
            );

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registration_form' => $form,
        ]);
    }
}

<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserStatus;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EmailVerificationController extends AbstractController
{
    #[Route(
        '/verify-email/{token}',
        name: 'app_verify_email',
        methods: ['GET']
    )]
    public function verify(
        string $token,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $userRepository->findOneBy([
            'emailVerificationToken' => $token,
        ]);

        if ($user === null) {
            $this->addFlash(
                'error',
                'The verification link is invalid or expired.'
            );

            return $this->redirectToRoute('app_login');
        }

        if ($user->getStatus() === UserStatus::UNVERIFIED) {
            $user->setStatus(UserStatus::ACTIVE);

            $user->setEmailVerificationToken(null);

            $entityManager->flush();

            $this->addFlash(
                'success',
                'Your email has been successfully verified.'
            );

            return $this->redirectToRoute('app_login');
        }

        if ($user->getStatus() === UserStatus::BLOCKED) {
            $this->addFlash(
                'error',
                'Your account is blocked.'
            );

            return $this->redirectToRoute('app_login');
        }

        $this->addFlash(
            'success',
            'Your email has already been verified.'
        );

        return $this->redirectToRoute('app_login');
    }
}

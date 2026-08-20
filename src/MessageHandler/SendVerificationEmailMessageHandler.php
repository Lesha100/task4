<?php

namespace App\MessageHandler;

use App\Message\SendVerificationEmailMessage;
use App\Repository\UserRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsMessageHandler]
final class SendVerificationEmailMessageHandler
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
    )
    {
    }

    public function __invoke(
        SendVerificationEmailMessage $message,
    ): void {

        $user = $this->userRepository->find($message->userId);

        if ($user === null) {
            return;
        }

        $verificationToken = $user->getEmailVerificationToken();

        if ($verificationToken === null) {
            return;
        }

        $verificationPath = $this->urlGenerator->generate(
            'app_verify_email',
            [
                'token' => $verificationToken,
            ],
        );

        $verificationUrl = rtrim($_ENV['APP_URL'], '/') . $verificationPath;

        $email = (new TemplatedEmail())
            ->from(new Address(
                'no-reply@task4.local',
                'User Management'
            ))
            ->to($user->getEmail())
            ->subject('Confirm your email address')
            ->htmlTemplate('email/verify_email.html.twig')
            ->context([
                'user' => $user,
                'verificationUrl' => $verificationUrl,
            ]);

        $this->mailer->send($email);
    }
}

<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Enum\UserStatus;
use App\Repository\UserRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class UserStatusSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly UserRepository $userRepository,
        private readonly RouterInterface $router,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [
                ['checkUser', 20],
            ],
        ];
    }

    public function checkUser(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        $publicRoutes = [
            'app_login',
            'app_register',
            'app_verify_email',
            '_preview_error',
        ];

        if (in_array($route, $publicRoutes, true)) {
            return;
        }

        $token = $this->tokenStorage->getToken();

        if ($token === null) {
            return;
        }

        $user = $token->getUser();

        if (!$user instanceof User) {
            return;
        }

        $currentUser = $this->userRepository->find($user->getId());

        if ($currentUser === null) {
            $this->invalidateUserSession($event);

            return;
        }

            if ($currentUser->getStatus() === UserStatus::BLOCKED) {
            $this->invalidateUserSession($event);

            return;
        }

        $this->tokenStorage->setToken($token);
    }

    private function invalidateUserSession(RequestEvent $event): void
    {
        $this->tokenStorage->setToken(null);

        $session = $event->getRequest()->getSession();

        if ($session !== null) {
            $session->invalidate();
        }

        $this->addFlash(
            $event,
            'error',
            'Your account no longer exists or has been blocked.'
        );

        $event->setResponse(
            new RedirectResponse(
                $this->router->generate('app_login')
            )
        );
    }

    private function addFlash(
        RequestEvent $event,
        string $type,
        string $message,
    ): void {
        $session = $event->getRequest()->getSession();

        if ($session !== null) {
            $session->getFlashBag()->add($type, $message);
        }
    }
}

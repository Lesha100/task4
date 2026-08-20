<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\UserService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class UserActivitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly UserService $userService,
        private readonly RouterInterface $router,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [
                'onKernelRequest',
                -100,
            ],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        $route = $request->attributes->get('_route');

        $ignoredRoutes = [
            'app_login',
            'app_register',
            'app_verify_email',
            'app_logout',
        ];

        if (in_array($route, $ignoredRoutes, true)) {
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

        try {
            $this->userService->ensureUserCanAct($user);
        } catch (\RuntimeException $exception) {
            $message = match ($exception->getMessage()) {
                'USER_BLOCKED'
                => 'Your account has been blocked.',

                'USER_NOT_FOUND'
                => 'Your account no longer exists.',

                default
                => 'Your session is no longer valid.',
            };

            $this->tokenStorage->setToken(null);

            if ($request->hasSession()) {
                $request->getSession()->invalidate();
            }

            $request->getSession()->getFlashBag()->add(
                'error',
                $message
            );

            $event->setResponse(
                new RedirectResponse(
                    $this->router->generate('app_login')
                )
            );
        }
    }
}

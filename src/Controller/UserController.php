<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserAction;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class UserController extends AbstractController
{
    #[Route(
        '/users',
        name: 'app_users',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        UserService $userService,
    ): Response {
        $sort = $request->query->get(
            'sort',
            'lastLoginAt'
        );

        $direction = strtolower(
            $request->query->get(
                'direction',
                'desc'
            )
        );

        $allowedSorts = [
            'name',
            'email',
            'lastLoginAt',
            'status',
            'createdAt',
        ];

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'lastLoginAt';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        return $this->render('user/index.html.twig', [
            'users' => $userService->getUsers(
                $sort,
                $direction
            ),
            'currentSort' => $sort,
            'currentDirection' => $direction,
        ]);
    }

    #[Route(
        '/users/actions',
        name: 'app_users_actions',
        methods: ['POST']
    )]
    public function actions(
        Request $request,
        UserService $userService,
        TokenStorageInterface $tokenStorage,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'users_actions',
            $request->request->get('_token')
        )) {
            $this->addFlash(
                'error',
                'Invalid CSRF token.'
            );

            return $this->redirectToRoute('app_users');
        }

        $action = $request->request->get('action');

        $allowedActions = [
            UserAction::BLOCK->value,
            UserAction::UNBLOCK->value,
            UserAction::DELETE->value,
            'delete_unverified',
        ];

        if (!in_array($action, $allowedActions, true)) {
            $this->addFlash(
                'error',
                'Unknown action.'
            );

            return $this->redirectToRoute('app_users');
        }

        if ($action === 'delete_unverified') {
            $unverifiedUsers = $userService->getUsers(
                'createdAt',
                'desc'
            );

            $ids = [];

            foreach ($unverifiedUsers as $user) {
                if (
                    $user->getStatus()->value === 'unverified'
                    && $user->getId() !== null
                ) {
                    $ids[] = $user->getId();
                }
            }

            if ($ids === []) {
                $this->addFlash(
                    'warning',
                    'There are no unverified users.'
                );

                return $this->redirectToRoute('app_users');
            }

            $currentUser = $this->getUser();

            $currentUserId = $currentUser instanceof User
                ? $currentUser->getId()
                : null;

            $containsCurrentUser = $currentUserId !== null
                && in_array($currentUserId, $ids, true);

            $count = $userService->deleteMany($ids);

            if ($containsCurrentUser) {
                $tokenStorage->setToken(null);

                $session = $request->getSession();

                if ($session !== null) {
                    $session->invalidate();
                }

                $this->addFlash(
                    'success',
                    'Your account has been deleted.'
                );

                return $this->redirectToRoute('app_login');
            }

            $this->addFlash(
                'success',
                sprintf(
                    '%d unverified user(s) deleted.',
                    $count
                )
            );

            return $this->redirectToRoute('app_users');
        }

        $ids = $request->request->all('selected');

        $ids = array_values(
            array_unique(
                array_filter(
                    array_map(
                        static fn ($id): int => (int) $id,
                        $ids
                    ),
                    static fn (int $id): bool => $id > 0
                )
            )
        );

        if ($ids === []) {
            $this->addFlash(
                'warning',
                'Select at least one user.'
            );

            return $this->redirectToRoute('app_users');
        }

        $currentUser = $this->getUser();

        $currentUserId = $currentUser instanceof User
            ? $currentUser->getId()
            : null;

        $containsCurrentUser = $currentUserId !== null
            && in_array($currentUserId, $ids, true);

        if ($action === UserAction::DELETE->value) {
            $count = $userService->deleteMany($ids);

            if ($containsCurrentUser) {
                $tokenStorage->setToken(null);

                $session = $request->getSession();

                if ($session !== null) {
                    $session->invalidate();
                }

                $this->addFlash(
                    'success',
                    'Your account has been deleted.'
                );

                return $this->redirectToRoute('app_login');
            }

            $this->addFlash(
                'success',
                sprintf(
                    '%d user(s) deleted.',
                    $count
                )
            );

            return $this->redirectToRoute('app_users');
        }

        if ($action === UserAction::BLOCK->value) {
            $count = $userService->blockMany($ids);

            if ($containsCurrentUser) {
                $tokenStorage->setToken(null);

                $session = $request->getSession();

                if ($session !== null) {
                    $session->invalidate();
                }

                $this->addFlash(
                    'error',
                    'Your account has been blocked.'
                );

                return $this->redirectToRoute('app_login');
            }

            $this->addFlash(
                'success',
                sprintf(
                    '%d user(s) blocked.',
                    $count
                )
            );

            return $this->redirectToRoute('app_users');
        }

        if ($action === UserAction::UNBLOCK->value) {
            $count = $userService->unblockMany($ids);

            $this->addFlash(
                'success',
                sprintf(
                    '%d user(s) unblocked.',
                    $count
                )
            );

            return $this->redirectToRoute('app_users');
        }

        return $this->redirectToRoute('app_users');
    }
}

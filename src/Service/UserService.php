<?php

namespace App\Service;

use App\Entity\User;
use App\Enum\UserStatus;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
    )
    {
    }

    public function ensureUserCanAct(User $user): void
    {
        $userId = $user->getId();

        if ($userId === null) {
            throw new \RuntimeException('USER_NOT_FOUND');
        }

        $actualUser = $this->userRepository->find($userId);

        if ($actualUser === null) {
            throw new \RuntimeException('USER_NOT_FOUND');
        }

        if ($actualUser->getStatus() === UserStatus::BLOCKED) {
            throw new \RuntimeException('USER_BLOCKED');
        }
    }

    public function getUsers(
        string $sort = 'lastLoginAt',
        string $direction = 'desc',
    ): array {
        return $this->userRepository->findAllOrdered(
            $sort,
            $direction
        );
    }

    public function block(User $user): void
    {
        $user->setStatus(UserStatus::BLOCKED);

        $this->entityManager->flush();
    }

    public function unblock(User $user): void
    {
        $user->setStatus(UserStatus::ACTIVE);

        $this->entityManager->flush();
    }

    public function delete(User $user): void
    {
        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }

    public function blockMany(array $ids): int
    {
        $users = $this->userRepository->findByIds($ids);

        $count = 0;

        foreach ($users as $user) {
            if ($user->getStatus() === UserStatus::BLOCKED) {
                continue;
            }

            $user->setStatus(UserStatus::BLOCKED);
            $count++;
        }

        if ($count > 0) {
            $this->entityManager->flush();
        }

        return $count;
    }

    public function unblockMany(array $ids): int
    {
        $users = $this->userRepository->findByIds($ids);

        $count = 0;

        foreach ($users as $user) {
            if ($user->getStatus() !== UserStatus::BLOCKED) {
                continue;
            }

            $user->setStatus(UserStatus::ACTIVE);
            $count++;
        }

        if ($count > 0) {
            $this->entityManager->flush();
        }

        return $count;
    }

    public function deleteMany(array $ids): int
    {
        $users = $this->userRepository->findByIds($ids);

        foreach ($users as $user) {
            $this->entityManager->remove($user);
        }

        if ($users !== []) {
            $this->entityManager->flush();
        }

        return count($users);
    }

    public function deleteAllUnverified(): int
    {
        $users = $this->userRepository->findUnverified();

        foreach ($users as $user) {
            $this->entityManager->remove($user);
        }

        if ($users !== []) {
            $this->entityManager->flush();
        }

        return count($users);
    }

    public function executeAction(
        string $action,
        User $targetUser,
    ): void {
        match ($action) {
            'block' => $this->block($targetUser),
            'unblock' => $this->unblock($targetUser),
            'delete' => $this->delete($targetUser),

            default => throw new \InvalidArgumentException(
                'Unknown user action.'
            ),
        };
    }
}

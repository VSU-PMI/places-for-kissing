<?php

declare(strict_types=1);

namespace App\Application\GetUser;

use App\Domain\User\User;
use App\Domain\User\UserNotFound;
use App\Domain\User\UserRepository;

final readonly class GetUserHandler
{
    public function __construct(
        private UserRepository $users,
    ) {
    }

    /**
     * @throws UserNotFound
     */
    public function __invoke(GetUser $query): User
    {
        return $this->users->find($query->id) ?? throw new UserNotFound();
    }
}

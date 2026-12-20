<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CreateUser\CreateUser;
use App\Application\CreateUser\CreateUserHandler;
use App\Domain\User\Role;
use App\Domain\User\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Управление пользователями администратором: операция createUser из contracts/auth.yaml.
 */
#[Route('/api/v1/users', name: 'user_')]
final readonly class UserController
{
    public function __construct(
        private JsonRequest $jsonRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, CreateUserHandler $createUser): Response
    {
        $this->currentUser->requireRole($request, Role::Admin);

        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'login' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Type('string'),
                new Assert\NotBlank(normalizer: 'trim'),
                new Assert\Length(max: User::LOGIN_MAX_LENGTH, normalizer: 'trim'),
            ]),
            'password' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Type('string'),
                new Assert\Length(min: AuthController::PASSWORD_MIN_LENGTH, max: AuthController::PASSWORD_MAX_LENGTH),
            ]),
            'role' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Type('string'),
                new Assert\Choice(choices: [Role::Admin->value, Role::Cashier->value, Role::Viewer->value]),
            ]),
        ]));

        $user = $createUser(new CreateUser(
            trim((string) $body['login']),
            (string) $body['password'],
            Role::from((string) $body['role']),
        ));

        return new ApiJsonResponse(UserResponse::toArray($user), Response::HTTP_CREATED);
    }
}

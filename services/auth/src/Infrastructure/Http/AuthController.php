<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\GetUser\GetUser;
use App\Application\GetUser\GetUserHandler;
use App\Application\Login\Login;
use App\Application\Login\LoginHandler;
use App\Application\RegisterViewer\RegisterViewer;
use App\Application\RegisterViewer\RegisterViewerHandler;
use App\Domain\User\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Вход и саморегистрация: операции register, login, me из contracts/auth.yaml.
 */
#[Route('/api/v1/auth', name: 'auth_')]
final readonly class AuthController
{
    public const int PASSWORD_MIN_LENGTH = 8;
    public const int PASSWORD_MAX_LENGTH = 255;

    public function __construct(
        private JsonRequest $jsonRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request, RegisterViewerHandler $registerViewer): Response
    {
        [$login, $password] = $this->readCredentials($request);
        $user = $registerViewer(new RegisterViewer($login, $password));

        return new ApiJsonResponse(UserResponse::toArray($user), Response::HTTP_CREATED);
    }

    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(Request $request, LoginHandler $login): Response
    {
        [$loginValue, $password] = $this->readCredentials($request);
        $result = $login(new Login($loginValue, $password));

        return new ApiJsonResponse([
            'token' => $result->token->token,
            'expiresAt' => $result->token->expiresAt->format(\DateTimeInterface::ATOM),
            'user' => UserResponse::toArray($result->user),
        ]);
    }

    #[Route('/me', name: 'me', methods: ['GET'])]
    public function me(Request $request, GetUserHandler $getUser): Response
    {
        $actor = $this->currentUser->authenticate($request);

        return new ApiJsonResponse(UserResponse::toArray($getUser(new GetUser($actor->id))));
    }

    /**
     * Тело по схеме Credentials: login (1..100) и password (8..255), пробелы по краям логина обрезаются.
     *
     * @return array{0: string, 1: string} login и password
     */
    private function readCredentials(Request $request): array
    {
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
                new Assert\Length(min: self::PASSWORD_MIN_LENGTH, max: self::PASSWORD_MAX_LENGTH),
            ]),
        ]));

        return [trim((string) $body['login']), (string) $body['password']];
    }
}

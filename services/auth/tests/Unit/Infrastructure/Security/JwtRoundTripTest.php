<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Security;

use App\Domain\User\Role;
use App\Domain\User\User;
use App\Infrastructure\Security\InvalidToken;
use App\Infrastructure\Security\JwtTokenIssuer;
use App\Infrastructure\Security\JwtVerifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class JwtRoundTripTest extends TestCase
{
    private const PRIVATE_KEY = __DIR__ . '/../../../../var/jwt/private.pem';
    private const PUBLIC_KEY = __DIR__ . '/../../../../var/jwt/public.pem';

    public function testIssuedTokenVerifiesBackToSameUser(): void
    {
        $id = Uuid::v7();
        $user = new User($id, 'boxoffice1', 'hash', Role::Cashier);

        $issued = $this->issuer()->issue($user);
        $verified = $this->verifier('auth')->verify($issued->token);

        self::assertTrue($id->equals($verified->userId));
        self::assertSame(Role::Cashier, $verified->role);
        self::assertGreaterThan(new \DateTimeImmutable(), $issued->expiresAt);
    }

    public function testRejectsTokenWithUnexpectedIssuer(): void
    {
        $issued = $this->issuer()->issue(new User(Uuid::v7(), 'moviefan', 'hash', Role::Viewer));

        $this->expectException(InvalidToken::class);
        $this->verifier('other')->verify($issued->token);
    }

    public function testRejectsTamperedToken(): void
    {
        $issued = $this->issuer()->issue(new User(Uuid::v7(), 'moviefan', 'hash', Role::Viewer));

        $this->expectException(InvalidToken::class);
        $this->verifier('auth')->verify($issued->token . 'x');
    }

    private function issuer(): JwtTokenIssuer
    {
        return new JwtTokenIssuer('', self::PRIVATE_KEY, 3600, 'auth');
    }

    private function verifier(string $issuer): JwtVerifier
    {
        return new JwtVerifier('', self::PUBLIC_KEY, $issuer);
    }
}

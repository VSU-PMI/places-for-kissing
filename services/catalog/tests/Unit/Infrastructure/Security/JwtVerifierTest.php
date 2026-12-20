<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Security;

use App\Infrastructure\Security\InvalidToken;
use App\Infrastructure\Security\JwtVerifier;
use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Проверка access-токенов публичным ключом. Ключи создаёт tests/bootstrap.php в var/jwt.
 */
final class JwtVerifierTest extends TestCase
{
    private const string ISSUER = 'auth';

    private static function keyDir(): string
    {
        return dirname(__DIR__, 4) . '/var/jwt';
    }

    private static function privateKey(): string
    {
        return (string) file_get_contents(self::keyDir() . '/private.pem');
    }

    private function verifier(string $issuer = self::ISSUER): JwtVerifier
    {
        return new JwtVerifier('', self::keyDir() . '/public.pem', $issuer);
    }

    /**
     * @param array<string, mixed> $claims
     */
    private static function sign(array $claims, ?string $key = null): string
    {
        return JWT::encode($claims, $key ?? self::privateKey(), 'RS256');
    }

    /**
     * @return array<string, mixed>
     */
    private static function validClaims(): array
    {
        $now = time();

        return [
            'iss' => self::ISSUER,
            'sub' => Uuid::v4()->toRfc4122(),
            'role' => 'admin',
            'iat' => $now,
            'exp' => $now + 3600,
        ];
    }

    public function testVerifiesValidToken(): void
    {
        $claims = self::validClaims();

        $verified = $this->verifier()->verify(self::sign($claims));

        self::assertSame($claims['sub'], $verified->userId->toRfc4122());
        self::assertSame('admin', $verified->role);
    }

    public function testRejectsUnexpectedIssuer(): void
    {
        $this->expectException(InvalidToken::class);

        $this->verifier('scheduling')->verify(self::sign(self::validClaims()));
    }

    public function testRejectsExpiredToken(): void
    {
        $claims = self::validClaims();
        $claims['iat'] = time() - 7200;
        $claims['exp'] = time() - 3600;

        $this->expectException(InvalidToken::class);

        $this->verifier()->verify(self::sign($claims));
    }

    public function testRejectsTokenSignedByAnotherKey(): void
    {
        $otherKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($otherKey, $otherPrivate);

        $this->expectException(InvalidToken::class);

        $this->verifier()->verify(self::sign(self::validClaims(), $otherPrivate));
    }

    public function testRejectsTokenWithoutRole(): void
    {
        $claims = self::validClaims();
        unset($claims['role']);

        $this->expectException(InvalidToken::class);

        $this->verifier()->verify(self::sign($claims));
    }
}

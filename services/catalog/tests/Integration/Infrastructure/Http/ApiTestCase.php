<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Firebase\JWT\JWT;
use League\OpenAPIValidation\PSR7\Exception\ValidationFailed as ContractViolation;
use League\OpenAPIValidation\PSR7\PathFinder;
use League\OpenAPIValidation\PSR7\ResponseValidator;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use League\OpenAPIValidation\Schema\Exception\SchemaMismatch;
use Nyholm\Psr7\Response as PsrResponse;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

/**
 * Основа интеграционных тестов API:
 * - перед каждым тестом тестовая база очищается;
 * - каждый ответ сверяется с contracts/catalog.yaml, расхождение валит тест.
 */
abstract class ApiTestCase extends WebTestCase
{
    private static ?ResponseValidator $contract = null;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->clearDatabase();
    }

    /**
     * Отправляет запрос и сверяет ответ с контрактом.
     *
     * Изменения требуют роль admin, поэтому по умолчанию запрос уходит с токеном администратора;
     * чтение (GET) открыто и токен просто игнорирует. Для проверки входа есть requestAnonymous и token('viewer').
     *
     * @param array<mixed>|string|null $body  массив кодируется в JSON, строка уходит как есть (для проверки битого JSON)
     * @param string|null              $token access-токен; null — токен администратора по умолчанию
     */
    protected function request(string $method, string $uri, array|string|null $body = null, ?string $token = null): Response
    {
        return $this->send($method, $uri, $body, $token ?? $this->token());
    }

    /**
     * Запрос без заголовка Authorization — для проверки ответа 401.
     *
     * @param array<mixed>|string|null $body
     */
    protected function requestAnonymous(string $method, string $uri, array|string|null $body = null): Response
    {
        return $this->send($method, $uri, $body, null);
    }

    /**
     * @param array<mixed>|string|null $body
     */
    private function send(string $method, string $uri, array|string|null $body, ?string $bearer): Response
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($bearer !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $bearer;
        }

        $this->client->request(
            $method,
            $uri,
            server: $server,
            content: is_array($body) ? json_encode($body, \JSON_THROW_ON_ERROR) : $body,
        );

        $response = $this->client->getResponse();
        $this->assertResponseMatchesContract($method, $uri, $response);

        return $response;
    }

    /**
     * Подписывает тестовый access-токен приватным ключом из пары, созданной в tests/bootstrap.php.
     * Приложение проверит его публичным ключом той же пары (JWT_PUBLIC_KEY_FILE в .env.test).
     */
    protected function token(string $role = 'admin', ?Uuid $sub = null): string
    {
        $now = time();

        return JWT::encode(
            [
                'iss' => 'auth',
                'sub' => ($sub ?? Uuid::v4())->toRfc4122(),
                'role' => $role,
                'iat' => $now,
                'exp' => $now + 3600,
            ],
            (string) file_get_contents(self::$kernel->getProjectDir() . '/var/jwt/private.pem'),
            'RS256',
        );
    }

    /**
     * @return array<mixed> тело последнего ответа
     */
    protected function responseBody(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * Ответ описан в контракте для этого адреса и метода: статус, заголовки и тело по схеме.
     */
    protected function assertResponseMatchesContract(string $method, string $uri, Response $response): void
    {
        $contract = self::contract();

        // Адрес из запроса (/api/v1/genres/0193...) → операция контракта (/api/v1/genres/{genreId}).
        $operations = (new PathFinder($contract->getSchema(), $uri, $method))->search();
        self::assertNotEmpty($operations, sprintf('%s %s не описан в контракте', $method, $uri));

        try {
            // Валидатор понимает ответы в формате PSR-7: переносим в него статус, заголовки и тело.
            $psrResponse = new PsrResponse($response->getStatusCode(), $response->headers->all(), (string) $response->getContent());
            $contract->validate($operations[0], $psrResponse);
        } catch (ContractViolation $violation) {
            self::fail(sprintf(
                "Ответ %d на %s %s не соответствует контракту:\n%s\nТело ответа: %s",
                $response->getStatusCode(),
                $method,
                $uri,
                self::describe($violation),
                // Страница ошибки Symfony занимает тысячи строк, для понимания хватает начала.
                mb_strimwidth((string) $response->getContent(), 0, 500, '…'),
            ));
        }
    }

    private static function contract(): ResponseValidator
    {
        // Каталог contracts/ лежит в корне репозитория; в контейнере он смонтирован в /contracts.
        return self::$contract ??= (new ValidatorBuilder())
            ->fromYamlFile(self::$kernel->getProjectDir() . '/../../contracts/catalog.yaml')
            ->getResponseValidator();
    }

    /**
     * Сообщения всей цепочки причин: верхнее говорит, какой ответ не прошёл, нижние — какое поле и почему.
     */
    private static function describe(\Throwable $violation): string
    {
        $lines = [];
        for ($reason = $violation; $reason !== null; $reason = $reason->getPrevious()) {
            $line = $reason->getMessage();
            if ($reason instanceof SchemaMismatch && $reason->dataBreadCrumb() !== null) {
                $line .= ' [поле: ' . implode('.', $reason->dataBreadCrumb()->buildChain()) . ']';
            }
            $lines[] = '- ' . $line;
        }

        return implode("\n", $lines);
    }

    /**
     * Очищает все таблицы сущностей. CASCADE очищает и таблицы связей, которые на них ссылаются.
     */
    private function clearDatabase(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $tables = array_map(
            static fn (ClassMetadata $metadata): string => $metadata->getTableName(),
            $entityManager->getMetadataFactory()->getAllMetadata(),
        );

        if ($tables !== []) {
            $entityManager->getConnection()->executeStatement('TRUNCATE ' . implode(', ', $tables) . ' CASCADE');
        }
    }
}

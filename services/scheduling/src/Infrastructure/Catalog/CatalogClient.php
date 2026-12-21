<?php

declare(strict_types=1);

namespace App\Infrastructure\Catalog;

/*
 * Небольшой HTTP-клиент catalog без общей базы данных: Scheduling владеет только своими данными.
 */

use App\Domain\Film\FilmProvider;
use App\Infrastructure\Observability\RequestId;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class CatalogClient implements FilmProvider
{
    public function __construct(private string $baseUrl, private RequestStack $requests)
    {
    }

    /** @return array{id:string,title?:string,durationMinutes:int,status:string} */
    public function getFilm(string $id): array
    {
        $url = rtrim($this->baseUrl, '/') . '/api/v1/films/' . $id;
        $request = $this->requests->getMainRequest();
        $id = $request === null ? RequestId::generate() : RequestId::get($request);
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true,
            'header' => ['Accept: application/json', RequestId::HEADER . ': ' . $id],
        ]]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $m)) {
                $status = (int) $m[1];
            }
        }
        if ($body === false || $status === 0) {
            throw new CatalogUnavailable('Could not reach catalog');
        }
        if ($status === 404) {
            throw new FilmNotFound('Film not found');
        }
        if ($status < 200 || $status >= 300) {
            throw new CatalogUnavailable('Catalog returned an error');
        }
        try {
            $film = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new CatalogUnavailable('Invalid response from catalog');
        }
        if (!is_array($film) || !isset($film['durationMinutes'],$film['status']) || !is_int($film['durationMinutes']) || !is_string($film['status'])) {
            throw new CatalogUnavailable('Catalog response does not match the contract');
        }

        return $film;
    }
}

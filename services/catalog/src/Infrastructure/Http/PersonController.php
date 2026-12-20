<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CreatePerson\CreatePerson;
use App\Application\CreatePerson\CreatePersonHandler;
use App\Application\DeletePerson\DeletePerson;
use App\Application\DeletePerson\DeletePersonHandler;
use App\Application\GetPerson\GetPerson;
use App\Application\GetPerson\GetPersonHandler;
use App\Application\ListPeople\ListPeopleHandler;
use App\Application\UpdatePerson\UpdatePerson;
use App\Application\UpdatePerson\UpdatePersonHandler;
use App\Domain\Person\Person;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Справочник людей: операции listPeople, createPerson, getPerson, updatePerson, deletePerson из contracts/catalog.yaml.
 */
#[Route('/api/v1/people', name: 'person_')]
final readonly class PersonController
{
    public function __construct(
        private JsonRequest $jsonRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(ListPeopleHandler $listPeople): Response
    {
        return new ApiJsonResponse(['items' => array_map(self::toArray(...), $listPeople())]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, CreatePersonHandler $createPerson): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $name = $this->readName($request);

        return new ApiJsonResponse(self::toArray($createPerson(new CreatePerson($name))), Response::HTTP_CREATED);
    }

    #[Route('/{personId}', name: 'get', methods: ['GET'])]
    public function get(string $personId, GetPersonHandler $getPerson): Response
    {
        return new ApiJsonResponse(self::toArray($getPerson(new GetPerson($personId))));
    }

    #[Route('/{personId}', name: 'update', methods: ['PUT'])]
    public function update(string $personId, Request $request, UpdatePersonHandler $updatePerson): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $name = $this->readName($request);

        return new ApiJsonResponse(self::toArray($updatePerson(new UpdatePerson($personId, $name))));
    }

    #[Route('/{personId}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $personId, Request $request, DeletePersonHandler $deletePerson): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $deletePerson(new DeletePerson($personId));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Тело по схеме PersonInput: только поле name, строка от 1 до 255 символов без учёта пробелов по краям.
     */
    private function readName(Request $request): string
    {
        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'name' => new Assert\Sequentially([
                new Assert\Type('string'),
                new Assert\NotBlank(normalizer: 'trim'),
                new Assert\Length(max: Person::NAME_MAX_LENGTH, normalizer: 'trim'),
            ]),
        ]));

        return trim($body['name']);
    }

    /**
     * Человек по схеме Person.
     *
     * @return array{id: string, name: string}
     */
    private static function toArray(Person $person): array
    {
        return ['id' => $person->id()->toRfc4122(), 'name' => $person->name()];
    }
}

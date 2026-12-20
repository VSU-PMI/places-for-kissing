<?php
declare(strict_types=1);
namespace App\Infrastructure\Http;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;
final readonly class JsonRequest
{
    public function __construct(private ValidatorInterface $validator) {}
    /** @return array<string,mixed> */
    public function decode(Request $request,Constraint $constraint): array
    {
        try { $body=json_decode($request->getContent(),false,512,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new MalformedRequest('Тело запроса не является корректным JSON'); }
        if (!$body instanceof \stdClass) throw new MalformedRequest('Тело запроса должно быть JSON-объектом');
        $data=get_object_vars($body); $violations=$this->validator->validate($data,$constraint);
        if (count($violations)>0) throw ValidationFailed::fromViolations($violations);
        return $data;
    }
}

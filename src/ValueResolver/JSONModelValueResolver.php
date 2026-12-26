<?php

declare(strict_types=1);

namespace PHPModelGenerator\Bundle\ValueResolver;

use JsonException;
use PHPModelGenerator\Exception\ErrorRegistryExceptionInterface;
use PHPModelGenerator\Exception\JSONModelValidationException;
use PHPModelGenerator\Interfaces\JSONModelInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Instantiates the generated model a controller argument is typed with from the JSON body of the request
 */
class JSONModelValueResolver implements ValueResolverInterface
{
    /**
     * @return JSONModelInterface[]
     *
     * @throws BadRequestHttpException If the body is not a JSON object or if the validation of the model fails. The
     *                                 exception of the failed validation is available via getPrevious()
     */
    public function resolve(Request $request, ArgumentMetadata $argument): array
    {
        $modelClass = $argument->getType();

        if (
            $modelClass === null ||
            $argument->isVariadic() ||
            !is_subclass_of($modelClass, JSONModelInterface::class)
        ) {
            return [];
        }

        $modelData = $this->decodeBody($request->getContent());

        try {
            return [new $modelClass($modelData)];
        } catch (JSONModelValidationException | ErrorRegistryExceptionInterface $exception) {
            // Converted here instead of mapping the exception classes to a status code for the whole application: a
            // model which is not created from the request and fails to validate is an error of the server
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }

    private function decodeBody(string $body): array
    {
        if ($body === '') {
            return [];
        }

        try {
            $modelData = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new BadRequestHttpException(
                "Invalid request body: malformed JSON ({$exception->getMessage()})",
                $exception,
            );
        }

        // An empty list is accepted as PHP clients encode an empty object as []. A list is detected by the body as
        // array_is_list() also matches objects with the keys "0", "1", ...
        if (!is_array($modelData) || ($modelData !== [] && ltrim($body)[0] === '[')) {
            throw new BadRequestHttpException(
                sprintf("Invalid request body: requires a JSON object, got '%s'", gettype($modelData)),
            );
        }

        return $modelData;
    }
}

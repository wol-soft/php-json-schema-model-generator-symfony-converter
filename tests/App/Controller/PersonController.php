<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Person;
use App\SingleErrorModel\Person as SingleErrorPerson;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PersonController extends AbstractController
{
    #[Route('/', name: 'person_index', methods: ['POST'])]
    public function index(Person $person): Response
    {
        return new Response("{$person->getName()}: {$person->getAge()}");
    }

    #[Route('/single-error', name: 'person_single_error', methods: ['POST'])]
    public function singleError(SingleErrorPerson $person): Response
    {
        return new Response("{$person->getName()}: {$person->getAge()}");
    }

    #[Route('/forward', name: 'person_forward', methods: ['POST'])]
    public function forwardModel(): Response
    {
        return $this->forward(self::class . '::index', ['person' => new Person(['name' => 'Forwarded', 'age' => 1])]);
    }

    #[Route('/server-error', name: 'person_server_error', methods: ['POST'])]
    public function serverError(): Response
    {
        return new Response((new Person(['name' => 0]))->getName());
    }
}

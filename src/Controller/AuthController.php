<?php

namespace App\Controller;

use App\Dto\Output\UserOutput;
use App\Dto\RegisterRequest;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api', format: 'json')]
final class AuthController extends AbstractController
{
    #[Route('/register', name: 'api_register', methods: ['POST'])]
    public function register(
        #[MapRequestPayload] RegisterRequest $request,
        ValidatorInterface $validator,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        ClockInterface $clock,
    ): JsonResponse {
        $user = new User($request->email, $request->displayName, $clock->now());

        // The request is valid. The entity validation checks that the email is not registered yet.
        $violations = $validator->validate($user);
        if (\count($violations) > 0) {
            throw new UnprocessableEntityHttpException(previous: new ValidationFailedException($user, $violations));
        }

        $user->setPassword($passwordHasher->hashPassword($user, $request->password));
        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json(UserOutput::fromEntity($user), 201);
    }

    #[Route('/me', name: 'api_me', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(UserOutput::fromEntity($user));
    }
}

<?php

namespace App\Controller\Api;

use App\Entity\ApiToken;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    #[Route('/api/auth/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid JSON request.',
            ], 400);
        }

        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '' || $password === '') {
            return $this->json([
                'success' => false,
                'message' => 'Email and password are required.',
            ], 400);
        }

        $user = $userRepository->findOneBy(['email' => $email]);

        if (
            $user === null
            || !$user->isActive()
            || !$passwordHasher->isPasswordValid($user, $password)
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid credentials or inactive account.',
            ], 401);
        }

        $plainToken = bin2hex(random_bytes(32));

        $apiToken = new ApiToken();
        $apiToken
            ->setTokenHash(hash('sha256', $plainToken))
            ->setUser($user)
            ->setExpiresAt(new \DateTimeImmutable('+30 days'));

        $entityManager->persist($apiToken);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Login successful.',
            'token' => $plainToken,
            'tokenType' => 'Bearer',
            'expiresAt' => $apiToken->getExpiresAt()?->format(\DateTimeInterface::ATOM),
            'employee' => [
                'id' => $user->getId(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ],
        ]);
    }
}

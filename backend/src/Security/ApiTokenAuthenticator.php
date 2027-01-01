<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\ApiTokenRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class ApiTokenAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly ApiTokenRepository $apiTokenRepository
    ) {
    }

    
    public function supports(Request $request): ?bool
    {
        $authorization = trim($request->headers->get('Authorization', ''));

        if (preg_match('/^Bearer\s+gfmon_/i', $authorization) === 1) {
            return false;
        }

        return preg_match('/^Bearer\s+/i', $authorization) === 1;
    }


    public function authenticate(Request $request): SelfValidatingPassport
    {
        $authorization = $request->headers->get('Authorization', '');

        if (!preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $matches)) {
            throw new BadCredentialsException('Invalid authorization header.');
        }

        $plainToken = trim($matches[1]);
        $tokenHash = hash('sha256', $plainToken);

        return new SelfValidatingPassport(
            new UserBadge(
                $tokenHash,
                function (string $tokenHash): UserInterface {
                    $apiToken = $this->apiTokenRepository->findValidToken($tokenHash);
                    $user = $apiToken?->getUser();

                    if (!$user instanceof User) {
                        throw new UserNotFoundException('Invalid or expired API token.');
                    }

                    return $user;
                }
            )
        );
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName
    ): ?Response {
        return null;
    }

    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception
    ): ?Response {
        return new JsonResponse([
            'success' => false,
            'message' => 'Authentication failed.',
        ], Response::HTTP_UNAUTHORIZED);
    }

    public function start(
        Request $request,
        ?AuthenticationException $authException = null
    ): Response {
        return new JsonResponse([
            'success' => false,
            'message' => 'Authentication required.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}

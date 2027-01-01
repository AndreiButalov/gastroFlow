<?php

declare(strict_types=1);

namespace App\Security;

use App\Service\MonitorTokenService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class MonitorTokenAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly MonitorTokenService $monitorTokenService,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        $authorization = $request->headers->get('Authorization', '');

        return preg_match('/^Bearer\s+gfmon_/i', $authorization) === 1;
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        $authorization = $request->headers->get('Authorization', '');

        if (!preg_match('/^Bearer\s+(gfmon_.+)$/i', trim($authorization), $matches)) {
            throw new BadCredentialsException('Invalid monitor token.');
        }

        $plainToken = trim($matches[1]);

        return new SelfValidatingPassport(
            new UserBadge(
                hash('sha256', $plainToken),
                function () use ($plainToken): UserInterface {
                    $monitor = $this->monitorTokenService->findMonitorByToken($plainToken);

                    if ($monitor === null) {
                        throw new UserNotFoundException('Invalid or inactive monitor token.');
                    }

                    return new MonitorUser($monitor);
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
            'message' => 'Monitor authentication failed.',
        ], Response::HTTP_UNAUTHORIZED);
    }

    public function start(
        Request $request,
        ?AuthenticationException $authException = null
    ): Response {
        return new JsonResponse([
            'success' => false,
            'message' => 'Monitor authentication required.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Security\MonitorUser;
use App\Service\MonitorTokenService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/monitors', name: 'api_monitors_')]
class MonitorController extends AbstractController
{
    public function __construct(
        private readonly MonitorTokenService $monitorTokenService,
    ) {
    }

    /**
     * Initial monitor pairing.
     */
    #[Route('/connect', name: 'connect', methods: ['POST'])]
    public function connect(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data) || !isset($data['token']) || !is_string($data['token'])) {
            return $this->json([
                'success' => false,
                'message' => 'A valid monitor token is required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $plainToken = trim($data['token']);

        if ($plainToken === '') {
            return $this->json([
                'success' => false,
                'message' => 'A valid monitor token is required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $monitor = $this->monitorTokenService->findMonitorByToken($plainToken);

        if ($monitor === null) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid or inactive monitor token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $this->json([
            'success' => true,
            'monitor' => [
                'id' => $monitor->getId(),
                'name' => $monitor->getName(),
            ],
            'station' => [
                'id' => $monitor->getStation()->getId(),
                'name' => $monitor->getStation()->getName(),
                'code' => $monitor->getStation()->getCode(),
            ],
        ]);
    }

    /**
     * Returns the currently authenticated monitor.
     */
    #[Route('/me', name: 'me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof MonitorUser) {
            return $this->json([
                'success' => false,
                'message' => 'Monitor authentication required.',
            ], Response::HTTP_FORBIDDEN);
        }

        $monitor = $user->getMonitor();
        $station = $monitor->getStation();

        return $this->json([
            'success' => true,
            'monitor' => [
                'id' => $monitor->getId(),
                'name' => $monitor->getName(),
            ],
            'station' => [
                'id' => $station->getId(),
                'name' => $station->getName(),
                'code' => $station->getCode(),
            ],
        ]);
    }
}
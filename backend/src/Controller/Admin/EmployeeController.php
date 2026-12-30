<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EmployeeController extends AbstractController
{
    #[Route('/admin/employees', name: 'admin_employees', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $employees = $userRepository->findBy([], [
            'lastName' => 'ASC',
            'firstName' => 'ASC',
        ]);

        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($employees as $employee) {
            if ($employee->isActive()) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }
        }

        return $this->render('admin/employees/index.html.twig', [
            'employees' => $employees,
            'totalCount' => count($employees),
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
        ]);
    }
}

<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class EmployeeController extends AbstractController
{
    #[Route('/admin/employees', name: 'admin_employees', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $allUsers = $userRepository->findBy([], [
            'lastName' => 'ASC',
            'firstName' => 'ASC',
        ]);

        $employees = array_filter(
            $allUsers,
            static fn (User $user): bool => !in_array('ROLE_ADMIN', $user->getRoles(), true)
        );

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

    #[Route('/admin/employees/new', name: 'admin_employees_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $userRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('create_employee', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
            }

            $firstName = trim((string) $request->request->get('firstName'));
            $lastName = trim((string) $request->request->get('lastName'));
            $email = strtolower(trim((string) $request->request->get('email')));
            $password = (string) $request->request->get('password');

            if ($firstName === '') {
                $errors[] = 'Bitte gib einen Vornamen ein.';
            }

            if ($lastName === '') {
                $errors[] = 'Bitte gib einen Nachnamen ein.';
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Bitte gib eine gültige E-Mail-Adresse ein.';
            }

            if ($email !== '' && $userRepository->findOneBy(['email' => $email])) {
                $errors[] = 'Diese E-Mail-Adresse wird bereits verwendet.';
            }

            if (mb_strlen($password) < 12) {
                $errors[] = 'Das Passwort muss mindestens 12 Zeichen lang sein.';
            }

            if (empty($errors)) {
                $employee = new User();
                $employee->setFirstName($firstName);
                $employee->setLastName($lastName);
                $employee->setEmail($email);
                $employee->setRoles(['ROLE_WAITER']);
                $employee->setIsActive(true);
                $employee->setPassword(
                    $passwordHasher->hashPassword($employee, $password)
                );

                $entityManager->persist($employee);
                $entityManager->flush();

                $this->addFlash('success', 'Der Mitarbeiter wurde erfolgreich angelegt.');

                return $this->redirectToRoute('admin_employees');
            }
        }

        return $this->render('admin/employees/new.html.twig', [
            'errors' => $errors,
            'formData' => [
                'firstName' => $request->request->get('firstName', ''),
                'lastName' => $request->request->get('lastName', ''),
                'email' => $request->request->get('email', ''),
            ],
        ]);
    }
}

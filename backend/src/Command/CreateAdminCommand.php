<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Creates an administrator account.'
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $io->title('GastroFlow - Administrator erstellen');

        $email = strtolower(trim($io->ask('E-Mail-Adresse')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('Bitte gib eine gültige E-Mail-Adresse ein.');
            return Command::FAILURE;
        }

        if ($this->userRepository->findOneBy(['email' => $email])) {
            $io->error('Diese E-Mail-Adresse ist bereits registriert.');
            return Command::FAILURE;
        }

        $firstName = trim($io->ask('Vorname'));
        $lastName = trim($io->ask('Nachname'));

        if ($firstName === '' || $lastName === '') {
            $io->error('Vorname und Nachname dürfen nicht leer sein.');
            return Command::FAILURE;
        }

        $password = $io->askHidden('Passwort');

        if (!is_string($password) || strlen($password) < 12) {
            $io->error('Das Passwort muss mindestens 12 Zeichen lang sein.');
            return Command::FAILURE;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $user->setRoles(['ROLE_ADMIN']);
        $user->setIsActive(true);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $password)
        );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Der Administrator wurde erfolgreich erstellt.');

        return Command::SUCCESS;
    }
}
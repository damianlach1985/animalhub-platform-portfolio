<?php

declare(strict_types=1);

namespace App\Platform\Identity\Infrastructure\Console;

use App\Platform\Identity\Infrastructure\Security\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand(name: 'app:user:create', description: 'Create a local API user')]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim($input->getArgument('email')));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('Provide a valid email address.');

            return self::INVALID;
        }

        $question = (new Question('Password'))->setHidden(true)->setHiddenFallback(false);
        $password = $io->askQuestion($question);
        if (null === $password || strlen($password) < 12 || strlen($password) > 72) {
            $io->error('Use a password of 12 to 72 bytes.');

            return self::INVALID;
        }

        $user = new User(Uuid::v7()->toRfc4122(), $email);
        $user->changePasswordHash($this->passwordHasher->hashPassword($user, $password));

        try {
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            $io->error('A user with this email already exists.');

            return self::FAILURE;
        }

        $io->success('User created.');

        return self::SUCCESS;
    }
}

<?php

namespace App\Command;

use App\Entity\User;
use App\Entity\UserProfile;
use App\Enum\UserRoleEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Create a new admin user from the command line',
)]
class CreateAdminUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::OPTIONAL, 'The email of the admin user')
            ->addArgument('firstName', InputArgument::OPTIONAL, 'The first name of the admin user')
            ->addArgument('lastName', InputArgument::OPTIONAL, 'The last name of the admin user')
            ->addArgument('username', InputArgument::OPTIONAL, 'The username of the admin user')
            ->addArgument('password', InputArgument::OPTIONAL, 'The password of the admin user')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Create Admin User');

        // Get or prompt for email
        $emailArg = $input->getArgument('email');
        if (is_string($emailArg) && $emailArg !== '') {
            $email = $emailArg;
        } else {
            $question = new Question('Enter admin email: ');
            $question->setValidator(fn ($value) => !empty($value) ? $value : throw new \RuntimeException('Email cannot be empty'));
            /** @var QuestionHelper $questionHelper */
            $questionHelper = $this->getHelper('question');
            $emailResponse = $questionHelper->ask($input, $output, $question);
            if (!is_string($emailResponse)) {
                throw new \RuntimeException('Email must be a string');
            }
            $email = $emailResponse;
        }

        // Check if email already exists
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existingUser) {
            $io->error("User with email '{$email}' already exists!");
            return Command::FAILURE;
        }

        // Get or prompt for first name
        $firstNameArg = $input->getArgument('firstName');
        if (is_string($firstNameArg) && $firstNameArg !== '') {
            $firstName = $firstNameArg;
        } else {
            $question = new Question('Enter first name: ');
            $question->setValidator(fn ($value) => !empty($value) ? $value : throw new \RuntimeException('First name cannot be empty'));
            /** @var QuestionHelper $questionHelper */
            $questionHelper = $this->getHelper('question');
            $firstNameResponse = $questionHelper->ask($input, $output, $question);
            if (!is_string($firstNameResponse)) {
                throw new \RuntimeException('First name must be a string');
            }
            $firstName = $firstNameResponse;
        }

        // Get or prompt for last name
        $lastNameArg = $input->getArgument('lastName');
        if (is_string($lastNameArg) && $lastNameArg !== '') {
            $lastName = $lastNameArg;
        } else {
            $question = new Question('Enter last name: ');
            $question->setValidator(fn ($value) => !empty($value) ? $value : throw new \RuntimeException('Last name cannot be empty'));
            /** @var QuestionHelper $questionHelper */
            $questionHelper = $this->getHelper('question');
            $lastNameResponse = $questionHelper->ask($input, $output, $question);
            if (!is_string($lastNameResponse)) {
                throw new \RuntimeException('Last name must be a string');
            }
            $lastName = $lastNameResponse;
        }

        // Get or prompt for username
        $usernameArg = $input->getArgument('username');
        if (is_string($usernameArg) && $usernameArg !== '') {
            $username = $usernameArg;
        } else {
            $question = new Question('Enter username: ');
            $question->setValidator(fn ($value) => !empty($value) ? $value : throw new \RuntimeException('Username cannot be empty'));
            /** @var QuestionHelper $questionHelper */
            $questionHelper = $this->getHelper('question');
            $usernameResponse = $questionHelper->ask($input, $output, $question);
            if (!is_string($usernameResponse)) {
                throw new \RuntimeException('Username must be a string');
            }
            $username = $usernameResponse;
        }

        // Get or prompt for password
        $passwordArg = $input->getArgument('password');
        if (is_string($passwordArg) && $passwordArg !== '') {
            $password = $passwordArg;
        } else {
            $question = new Question('Enter password: ');
            $question->setHidden(true);
            $question->setValidator(fn ($value) => !empty($value) ? $value : throw new \RuntimeException('Password cannot be empty'));
            /** @var QuestionHelper $questionHelper */
            $questionHelper = $this->getHelper('question');
            $passwordResponse = $questionHelper->ask($input, $output, $question);
            if (!is_string($passwordResponse)) {
                throw new \RuntimeException('Password must be a string');
            }
            $password = $passwordResponse;
        }

        try {
            // Create User entity
            $user = new User();
            $user->setEmail($email);
            $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);
            $user->setRoles([UserRoleEnum::ADMIN->value]);

            // Create UserProfile entity
            $userProfile = new UserProfile();
            $userProfile->setFirstName($firstName);
            $userProfile->setLastName($lastName);
            $userProfile->setUsername($username);
            $userProfile->setUser($user);

            // Persist and flush
            $this->entityManager->persist($user);
            $this->entityManager->persist($userProfile);
            $this->entityManager->flush();

            $io->success('Admin user created successfully!');
            $io->table(
                ['Field', 'Value'],
                [
                    ['Email', $email],
                    ['First Name', $firstName],
                    ['Last Name', $lastName],
                    ['Username', $username],
                    ['Role', 'ADMIN'],
                ]
            );

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Failed to create admin user: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

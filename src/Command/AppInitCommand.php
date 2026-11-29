<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\User;
use App\Service\FixtureService;
use App\Service\UserService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:app-init',
    description: 'Initialize the application: create the first user and load initial categories and feeds',
)]
class AppInitCommand{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserService $userService,
        private readonly FixtureService $fixtureService,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Username of the initial user', shortcut: 'u')]
        string $username = 'admin',
        #[Option(description: 'Password of the initial user', shortcut: 'p')]
        string $password = 'admin',
    ): int {
        $userRepository = $this->em->getRepository(User::class);
        if ($userRepository->countUsers() === 0) {
            $this->userService->createUser($username, $password);
            $io->success("User \"$username\" has been created.");
        } else {
            $io->note('Users already exist, skipping user creation.');
        }

        $categoryRepository = $this->em->getRepository(Category::class);
        if ($categoryRepository->countCategories() === 0) {
            $this->fixtureService->execute();
            $io->success('Initial categories and feeds have been created.');
        } else {
            $io->note('Categories already exist, skipping fixtures.');
        }

        $io->success('Application initialized.');

        return Command::SUCCESS;
    }
}

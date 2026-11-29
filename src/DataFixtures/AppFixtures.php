<?php

namespace App\DataFixtures;

use App\Service\FixtureService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly FixtureService $fixtureService,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $this->fixtureService->execute();
    }
}

<?php

namespace App\Service;

use App\Entity\Category;
use App\Entity\Feed;
use Doctrine\ORM\EntityManagerInterface;

class FixtureService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function execute(): void
    {
        $category = new Category();
        $category->setName('Uncategorized');
        $this->em->persist($category);

        $feed = new Feed();
        $feed->setTitle('Korben');
        $feed->setUrl('https://korben.info/feed');
        $feed->setCategory($category);
        $this->em->persist($feed);

        $feed = new Feed();
        $feed->setTitle('Pixels');
        $feed->setUrl('https://www.lemonde.fr/pixels/rss_full.xml');
        $feed->setCategory($category);
        $this->em->persist($feed);

        $this->em->flush();
    }
}
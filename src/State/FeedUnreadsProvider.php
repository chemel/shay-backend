<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\FeedUnreads;
use App\Repository\EntryRepository;
use App\Repository\FeedRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Provides the number of unread entries of a feed.
 *
 * @implements ProviderInterface<FeedUnreads>
 */
class FeedUnreadsProvider implements ProviderInterface
{
    public function __construct(
        private readonly FeedRepository $feedRepository,
        private readonly EntryRepository $entryRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): FeedUnreads
    {
        $feed = $this->feedRepository->find($uriVariables['id'] ?? null);

        if (null === $feed) {
            throw new NotFoundHttpException('RSS Feed not found');
        }

        return new FeedUnreads(
            (string) $feed->getId(),
            $this->entryRepository->countUnreads($feed)
        );
    }
}

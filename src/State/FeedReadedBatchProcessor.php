<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\FeedReadedBatch;
use App\Repository\EntryRepository;

/**
 * Updates the read status of all the entries of one or several feeds.
 *
 * @implements ProcessorInterface<FeedReadedBatch, null>
 */
class FeedReadedBatchProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntryRepository $entryRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->entryRepository->updateReadedByFeeds(array_values(array_unique($data->ids)), $data->readed);

        return null;
    }
}

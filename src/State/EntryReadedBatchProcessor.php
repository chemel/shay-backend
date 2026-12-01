<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\EntryReadedBatch;
use App\Repository\EntryRepository;

/**
 * Updates the read status of several entries at once.
 *
 * @implements ProcessorInterface<EntryReadedBatch, null>
 */
class EntryReadedBatchProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntryRepository $entryRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->entryRepository->updateReaded(array_values(array_unique($data->ids)), $data->readed);

        return null;
    }
}

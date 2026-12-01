<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\CategoryReadedBatch;
use App\Repository\EntryRepository;

/**
 * Updates the read status of all the entries of one or several categories.
 *
 * @implements ProcessorInterface<CategoryReadedBatch, null>
 */
class CategoryReadedBatchProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntryRepository $entryRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->entryRepository->updateReadedByCategories(array_values(array_unique($data->ids)), $data->readed);

        return null;
    }
}

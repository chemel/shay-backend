<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\CategoryUnreads;
use App\Repository\CategoryRepository;
use App\Repository\EntryRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Provides the number of unread entries of a category.
 *
 * @implements ProviderInterface<CategoryUnreads>
 */
class CategoryUnreadsProvider implements ProviderInterface
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly EntryRepository $entryRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CategoryUnreads
    {
        $category = $this->categoryRepository->find($uriVariables['id'] ?? null);

        if (null === $category) {
            throw new NotFoundHttpException('Category not found');
        }

        return new CategoryUnreads(
            (string) $category->getId(),
            $this->entryRepository->countUnreadsByCategory($category)
        );
    }
}

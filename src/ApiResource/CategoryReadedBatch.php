<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model;
use App\State\CategoryReadedBatchProcessor;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Updates the read status of all the entries of one or several categories.
 */
#[ApiResource(
    shortName: 'Category',
    operations: [
        new Post(
            name: 'api_categories_readed_batch',
            uriTemplate: '/categories/readed',
            status: 204,
            output: false,
            processor: CategoryReadedBatchProcessor::class,
            description: 'Updates the read status of all the entries of several categories',
            openapi: new Model\Operation(
                summary: 'Updates the read status of all the entries of several categories',
                description: 'Marks all the entries of the feeds of the given categories as read (or unread) in a single request. Unknown identifiers are ignored.',
                responses: [
                    204 => new Model\Response(
                        description: 'Read status updated successfully'
                    ),
                    400 => new Model\Response(
                        description: 'Invalid input'
                    ),
                    401 => new Model\Response(
                        description: 'Authentication required'
                    ),
                    422 => new Model\Response(
                        description: 'The list of identifiers is empty, too long or contains invalid UUIDs'
                    ),
                ]
            )
        ),
    ],
    denormalizationContext: ['groups' => ['category:readed:write']]
)]
class CategoryReadedBatch
{
    /**
     * @var string[]
     */
    #[ApiProperty(
        description: 'The unique identifiers of the categories whose entries must be updated',
        example: ['00000000-0000-0000-0000-000000000000']
    )]
    #[Groups('category:readed:write')]
    #[Assert\NotBlank]
    #[Assert\Count(max: 1000)]
    #[Assert\All([
        new Assert\Type('string'),
        new Assert\Uuid(),
    ])]
    public array $ids = [];

    #[ApiProperty(
        description: 'The read status to apply to the entries',
        example: true,
        default: true
    )]
    #[Groups('category:readed:write')]
    public bool $readed = true;
}

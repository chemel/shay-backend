<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model;
use App\State\EntryReadedBatchProcessor;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Updates the read status of several entries at once.
 */
#[ApiResource(
    shortName: 'Entry',
    operations: [
        new Post(
            name: 'api_entries_readed_batch',
            uriTemplate: '/entries/readed',
            status: 204,
            output: false,
            processor: EntryReadedBatchProcessor::class,
            description: 'Updates the read status of several RSS Feed entries',
            openapi: new Model\Operation(
                summary: 'Updates the read status of several entries',
                description: 'Marks several RSS Feed entries as read (or unread) in a single request. Unknown identifiers are ignored.',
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
    denormalizationContext: ['groups' => ['entry:readed:write']]
)]
class EntryReadedBatch
{
    /**
     * @var string[]
     */
    #[ApiProperty(
        description: 'The unique identifiers of the entries to update',
        example: ['00000000-0000-0000-0000-000000000000', '11111111-1111-1111-1111-111111111111']
    )]
    #[Groups('entry:readed:write')]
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
    #[Groups('entry:readed:write')]
    public bool $readed = true;
}

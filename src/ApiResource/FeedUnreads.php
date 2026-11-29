<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model;
use App\State\FeedUnreadsProvider;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Exposes the number of unread entries of a feed.
 */
#[ApiResource(
    shortName: 'Feed',
    operations: [
        new Get(
            name: 'api_feed_unreads',
            uriTemplate: '/feeds/{id}/unreads',
            requirements: ['id' => Requirement::UUID],
            provider: FeedUnreadsProvider::class,
            description: 'Counts the unread entries of a RSS Feed',
            openapi: new Model\Operation(
                summary: 'Counts the unread entries of a RSS Feed',
                description: 'Retrieves the number of entries of a RSS Feed that have not been read yet',
                responses: [
                    200 => new Model\Response(
                        description: 'Unread entries count retrieved successfully'
                    ),
                    401 => new Model\Response(
                        description: 'Authentication required'
                    ),
                    404 => new Model\Response(
                        description: 'RSS Feed not found'
                    ),
                ]
            )
        ),
    ],
    normalizationContext: ['groups' => ['feed_unreads:read']]
)]
class FeedUnreads
{
    #[ApiProperty(
        identifier: true,
        description: 'The unique identifier of the RSS Feed',
        example: '00000000-0000-0000-0000-000000000000'
    )]
    #[Groups('feed_unreads:read')]
    public string $id;

    #[ApiProperty(
        description: 'The number of unread entries of the RSS Feed',
        example: 42
    )]
    #[Groups('feed_unreads:read')]
    public int $unreads = 0;

    public function __construct(string $id, int $unreads = 0)
    {
        $this->id = $id;
        $this->unreads = $unreads;
    }
}

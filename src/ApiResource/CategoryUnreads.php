<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model;
use App\State\CategoryUnreadsProvider;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Exposes the number of unread entries of a category.
 */
#[ApiResource(
    shortName: 'Category',
    operations: [
        new Get(
            name: 'api_category_unreads',
            uriTemplate: '/categories/{id}/unreads',
            requirements: ['id' => Requirement::UUID],
            provider: CategoryUnreadsProvider::class,
            description: 'Counts the unread entries of a category',
            openapi: new Model\Operation(
                summary: 'Counts the unread entries of a category',
                description: 'Retrieves the number of entries of all the RSS Feeds of a category that have not been read yet',
                responses: [
                    200 => new Model\Response(
                        description: 'Unread entries count retrieved successfully'
                    ),
                    401 => new Model\Response(
                        description: 'Authentication required'
                    ),
                    404 => new Model\Response(
                        description: 'Category not found'
                    ),
                ]
            )
        ),
    ],
    normalizationContext: ['groups' => ['category_unreads:read']]
)]
class CategoryUnreads
{
    #[ApiProperty(
        identifier: true,
        description: 'The unique identifier of the category',
        example: '00000000-0000-0000-0000-000000000000'
    )]
    #[Groups('category_unreads:read')]
    public string $id;

    #[ApiProperty(
        description: 'The number of unread entries of the category',
        example: 42
    )]
    #[Groups('category_unreads:read')]
    public int $unreads = 0;

    public function __construct(string $id, int $unreads = 0)
    {
        $this->id = $id;
        $this->unreads = $unreads;
    }
}

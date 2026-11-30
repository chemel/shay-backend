<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model;
use App\State\UserPasswordChangeProcessor;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Allows the currently authenticated user to change their password.
 */
#[ApiResource(
    shortName: 'User',
    operations: [
        new Post(
            name: 'api_users_password_change',
            uriTemplate: '/users/password/change',
            status: 204,
            output: false,
            processor: UserPasswordChangeProcessor::class,
            description: 'Changes the password of the current user',
            openapi: new Model\Operation(
                summary: 'Changes the password of the current user',
                description: 'Changes the password of the currently authenticated user. The current password is required to confirm the change.',
                responses: [
                    204 => new Model\Response(
                        description: 'Password changed successfully'
                    ),
                    400 => new Model\Response(
                        description: 'Invalid input'
                    ),
                    401 => new Model\Response(
                        description: 'Authentication required'
                    ),
                    422 => new Model\Response(
                        description: 'The current password is wrong or the new password is invalid'
                    ),
                ]
            )
        ),
    ],
    denormalizationContext: ['groups' => ['user:password:write']]
)]
class UserPasswordChange
{
    #[ApiProperty(
        description: 'The current password of the user',
        example: 'oldP@ssw0rd'
    )]
    #[Groups('user:password:write')]
    #[Assert\NotBlank]
    #[UserPassword(message: 'The current password is wrong.')]
    public string $currentPassword = '';

    #[ApiProperty(
        description: 'The new password of the user',
        example: 'n3wP@ssw0rd'
    )]
    #[Groups('user:password:write')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 4096)]
    #[Assert\NotEqualTo(
        propertyPath: 'currentPassword',
        message: 'The new password must be different from the current password.'
    )]
    public string $newPassword = '';
}

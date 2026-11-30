<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\UserPasswordChange;
use App\Entity\User;
use App\Service\UserService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Changes the password of the currently authenticated user.
 *
 * The current password is checked by the UserPassword constraint during validation.
 *
 * @implements ProcessorInterface<UserPasswordChange, null>
 */
class UserPasswordChangeProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly UserService $userService,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            throw new UnauthorizedHttpException('Bearer', 'Authentication required.');
        }

        $this->userService->changePassword($user, $data->newPassword);

        return null;
    }
}

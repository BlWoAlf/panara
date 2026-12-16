<?php

namespace App\DTO\Output\User;

use App\DTO\Output\Role\RoleOutputDTO;
use Symfony\Component\Serializer\Attribute\Groups;

class UserOutputDTO
{
    #[Groups(groups: ['user:item', 'user:register', 'order:item'])]
    public ?int $id = null;

    #[Groups(groups: ['user:item', 'user:register', 'order:item'])]
    public ?string $name = null;

    /**
     * @var RoleOutputDTO[]
     */
    #[Groups(groups: ['user:item', 'user:register'])]
    public array $userRoles = [];

    #[Groups(groups: ['user:register'])]
    public ?string $token = null;

    #[Groups(groups: ['user:register'])]
    public ?string $refreshToken = null;
}

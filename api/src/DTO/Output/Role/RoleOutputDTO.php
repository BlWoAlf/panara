<?php

namespace App\DTO\Output\Role;

use Symfony\Component\Serializer\Attribute\Groups;

class RoleOutputDTO
{
    #[Groups(groups: ['user:item', 'user:register'])]
    public ?int $id = null;

    #[Groups(groups: ['user:item', 'user:register'])]
    public ?string $name = null;

    #[Groups(groups: ['user:item', 'user:register'])]
    public ?string $code = null;
}
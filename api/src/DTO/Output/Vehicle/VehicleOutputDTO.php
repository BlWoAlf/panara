<?php

namespace App\DTO\Output\Vehicle;

use Symfony\Component\Serializer\Attribute\Groups;

class VehicleOutputDTO
{
    #[Groups(groups: ['order:item', 'order:list'])]
    public ?int $id = null;

    #[Groups(groups: ['order:item', 'order:list'])]
    public ?string $name = null;

    #[Groups(groups: ['order:item', 'order:list'])]
    public ?string $identifierCode = null;
}

<?php

namespace App\DTO\Output\Order;

use App\DTO\Output\User\UserOutputDTO;
use App\DTO\Output\Vehicle\VehicleOutputDTO;
use Symfony\Component\Serializer\Attribute\Groups;

class OrderOutputDTO
{
    #[Groups(groups: ['order:item', 'order:list'])]
    public ?int $id = null;

    #[Groups(groups: ['order:item'])]
    public ?string $address = null;

    #[Groups(groups: ['order:item', 'order:list'])]
    public ?\DateTimeImmutable $workDatetime = null;

    #[Groups(groups: ['order:item'])]
    public ?string $description = null;

    /**
     * @var WorksListOutputDTO[]|null
     */
    #[Groups(groups: ['order:item'])]
    public ?array $worksList = null;

    /**
     * @var PartsListOutputDTO[]|null
     */
    #[Groups(groups: ['order:item'])]
    public ?array $partsList = null;

    #[Groups(groups: ['order:item', 'order:list'])]
    public ?VehicleOutputDTO $vehicle = null;

    #[Groups(groups: ['order:item', 'order:list'])]
    public ?int $status = null;

    #[Groups(groups: ['order:item'])]
    public ?UserOutputDTO $master = null;

    #[Groups(groups: ['order:item'])]
    public ?int $clientId = null;

    #[Groups(groups: ['order:item'])]
    public ?float $payment = null;

    #[Groups(groups: ['order:item'])]
    public ?\DateTimeImmutable $createdAt = null;

    #[Groups(groups: ['order:item'])]
    public ?\DateTimeImmutable $updatedAt = null;
}

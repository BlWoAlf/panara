<?php

namespace App\Factory;

use App\DTO\Output\Vehicle\VehicleOutputDTO;
use App\Entity\Vehicle;

class VehicleFactory
{
    public function makeVehicleOutputDTO(Vehicle $vehicle): VehicleOutputDTO
    {
        $vehicleOutputDTO = new VehicleOutputDTO();

        $vehicleOutputDTO->id = $vehicle->getId();
        $vehicleOutputDTO->name = $vehicle->getName();
        $vehicleOutputDTO->identifierCode = $vehicle->getIdentifierCode();

        return $vehicleOutputDTO;
    }
}

<?php

namespace App\Factory;

use App\DTO\Output\Role\RoleOutputDTO;
use App\Entity\Role;
use Doctrine\Common\Collections\Collection;

class RoleFactory
{
    public function makeRoleOutputDTO(Role $role): RoleOutputDTO
    {
        $roleOutputDTO = new RoleOutputDTO();

        $roleOutputDTO->id = $role->getId();
        $roleOutputDTO->name = $role->getName();
        $roleOutputDTO->code = $role->getCode();

        return $roleOutputDTO;
    }

    public function makeRoleOutputDTOCollection(Collection $roles): array
    {
        return array_map(fn (Role $role) => $this->makeRoleOutputDTO($role), $roles->toArray());
    }
}
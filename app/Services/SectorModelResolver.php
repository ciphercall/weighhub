<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class SectorModelResolver
{
    public function getModelClass(string $baseModelClass, ?int $sectorId = null, ?string $sectorName = null): string
    {
        return $baseModelClass;
    }

    public function getModelInstance(string $baseModelClass, ?int $sectorId = null, ?string $sectorName = null): Model
    {
        return new $baseModelClass();
    }

    public function getTableName(string $baseModelClass, ?int $sectorId = null, ?string $sectorName = null): string
    {
        return (new $baseModelClass())->getTable();
    }
}

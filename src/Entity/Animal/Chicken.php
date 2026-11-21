<?php

namespace SnapMine\Entity\Animal;

use SnapMine\Entity\EntityType;
use SnapMine\Entity\Metadata\MetadataType;
use SnapMine\Entity\Variant\ChickenVariant;
use SnapMine\Registry\Registries;
use SnapMine\Server;
use SnapMine\World\Location;

class Chicken extends Animal
{
    private ChickenVariant $variant;

    public function __construct(
        Server   $server,
        Location $location,
    )
    {
        parent::__construct($server, $location);

        $this->variant = $this->defaultVariant();
    }

    private function defaultVariant(): ChickenVariant
    {
        return $this->server->getRegistry(Registries::chickenVariant())
            ->get(ChickenVariant::TEMPERATE)->value;
    }

    /**
     * @return ChickenVariant
     */
    public function getVariant(): ChickenVariant
    {
        return $this->variant;
    }

    /**
     * @param ChickenVariant $variant
     */
    public function setVariant(ChickenVariant $variant): void
    {
        $this->variant = $variant;

        $this->setMetadata(17, MetadataType::CHICKEN_VARIANT, $this->variantId($variant));
    }

    private function variantId(ChickenVariant $variant): int
    {
        return $this->server->getRegistry(Registries::chickenVariant())->of($variant)->id;
    }

    /**
     * @inheritDoc
     */
    public function getType(): EntityType
    {
        return EntityType::CHICKEN;
    }
}
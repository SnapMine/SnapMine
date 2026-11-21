<?php

namespace SnapMine\Entity\Animal;

use SnapMine\Entity\EntityType;
use SnapMine\Entity\Metadata\MetadataType;
use SnapMine\Entity\Variant\FrogVariant;
use SnapMine\Registry\Registries;
use SnapMine\Server;
use SnapMine\World\Location;

class Frog extends Animal
{
    private FrogVariant $variant;
    private int $tongueTarget = 0;

    public function __construct(
        Server   $server,
        Location $location,
    )
    {
        parent::__construct($server, $location);

        $this->variant = $this->defaultVariant();
    }

    private function defaultVariant(): FrogVariant
    {
        return $this->server->getRegistry(Registries::frogVariant())
            ->get(FrogVariant::TEMPERATE)->value;
    }

    /**
     * @return FrogVariant
     */
    public function getVariant(): FrogVariant
    {
        return $this->variant;
    }

    /**
     * @param FrogVariant $variant
     */
    public function setVariant(FrogVariant $variant): void
    {
        $this->variant = $variant;

        $this->setMetadata(17, MetadataType::FROG_VARIANT, $this->variantId($variant));
    }

    private function variantId(FrogVariant $variant): int
    {
        return $this->server->getRegistry(Registries::frogVariant())->of($variant)->id;
    }

    /**
     * @return int
     */
    public function getTongueTarget(): int
    {
        return $this->tongueTarget;
    }

    /**
     * @param int $tongueTarget
     */
    public function setTongueTarget(int $tongueTarget): void
    {
        $this->tongueTarget = $tongueTarget;

        $this->setMetadata(18, MetadataType::OPTIONAL_VAR_INT, $this->tongueTarget);
    }

    public function getType(): EntityType
    {
        return EntityType::FROG;
    }
}
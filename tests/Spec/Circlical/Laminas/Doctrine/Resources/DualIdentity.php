<?php

namespace Spec\Circlical\Laminas\Doctrine\Resources;

use Circlical\Laminas\Doctrine\Model\CollectionDiffInterface;

/**
 * Exposes both identification mechanisms, with values that disagree, so specs
 * can prove which one CollectionDiff prefers.
 */
class DualIdentity implements CollectionDiffInterface
{
    private string $identifier;

    private int $id;

    public function __construct(string $identifier, int $id)
    {
        $this->identifier = $identifier;
        $this->id = $id;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getDiffIdentifier(): string
    {
        return $this->identifier;
    }

    public function copyValuesFrom(object $object): void
    {
    }
}

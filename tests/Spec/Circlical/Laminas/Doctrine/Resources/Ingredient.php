<?php

namespace Spec\Circlical\Laminas\Doctrine\Resources;

use Circlical\Laminas\Doctrine\Model\CollectionDiffInterface;

class Ingredient implements CollectionDiffInterface
{
    private string $name;

    private int $grams;

    public function __construct(string $name, int $grams = 0)
    {
        $this->name = $name;
        $this->grams = $grams;
    }

    public function getDiffIdentifier(): string
    {
        return $this->name;
    }

    public function copyValuesFrom(object $object): void
    {
        if (!$object instanceof self) {
            return;
        }

        $this->grams = $object->getGrams();
    }

    public function getGrams(): int
    {
        return $this->grams;
    }
}

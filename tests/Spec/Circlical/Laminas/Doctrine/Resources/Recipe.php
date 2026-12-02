<?php

namespace Spec\Circlical\Laminas\Doctrine\Resources;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Recipe
{
    private Collection $ingredients;

    public function __construct(array $ingredients = [])
    {
        $this->ingredients = new ArrayCollection($ingredients);
    }

    public function getIngredients(): Collection
    {
        return $this->ingredients;
    }
}

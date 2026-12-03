<?php

namespace Spec\Circlical\Laminas\Doctrine\Hydrator;

use Circlical\Laminas\Doctrine\Hydrator\CollectionDiffStrategy;
use Doctrine\Inflector\InflectorFactory;
use Doctrine\Laminas\Hydrator\Strategy\AbstractCollectionStrategy;
use Doctrine\Persistence\Mapping\ClassMetadata;
use PhpSpec\ObjectBehavior;
use ReflectionClass;
use Spec\Circlical\Laminas\Doctrine\Resources\Ingredient;
use Spec\Circlical\Laminas\Doctrine\Resources\Recipe;

include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/Ingredient.php';
include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/Recipe.php';

class CollectionDiffStrategySpec extends ObjectBehavior
{
    private function prepare(ClassMetadata $metadata, Recipe $recipe): void
    {
        $metadata->getReflectionClass()->willReturn(new ReflectionClass(Recipe::class));
        $this->setClassMetadata($metadata);
        $this->setCollectionName('ingredients');
        $this->setObject($recipe);
    }

    public function it_is_initializable()
    {
        $this->beConstructedWith(false);
        $this->shouldHaveType(CollectionDiffStrategy::class);
    }

    public function it_adds_new_items_and_removes_missing_ones_in_place(ClassMetadata $metadata)
    {
        $flour = new Ingredient('flour', 100);
        $sugar = new Ingredient('sugar', 50);
        $eggs = new Ingredient('eggs', 2);
        $recipe = new Recipe([$flour, $sugar]);

        $this->beConstructedWith(false);
        $this->prepare($metadata, $recipe);

        $result = $this->hydrate([new Ingredient('flour', 999), $eggs], null);

        $result->shouldBe($recipe->getIngredients());
        $result->contains($flour)->shouldBe(true);
        $result->contains($sugar)->shouldBe(false);
        $result->contains($eggs)->shouldBe(true);
        $result->count()->shouldBe(2);
    }

    public function it_leaves_retained_items_untouched_without_projection(ClassMetadata $metadata)
    {
        $flour = new Ingredient('flour', 100);

        $this->beConstructedWith(false);
        $this->prepare($metadata, new Recipe([$flour]));
        $this->hydrate([new Ingredient('flour', 250)], []);

        if ($flour->getGrams() !== 100) {
            throw new \RuntimeException('Retained item should not have been projected onto.');
        }
    }

    public function it_projects_submitted_values_onto_retained_items(ClassMetadata $metadata)
    {
        $flour = new Ingredient('flour', 100);
        $recipe = new Recipe([$flour]);

        $this->beConstructedWith(true);
        $this->prepare($metadata, $recipe);
        $this->hydrate([new Ingredient('flour', 250)], []);

        if ($flour->getGrams() !== 250 || $recipe->getIngredients()->first() !== $flour) {
            throw new \RuntimeException('The retained instance should carry the submitted values.');
        }
    }

    public function it_is_a_doctrine_collection_strategy()
    {
        $this->beConstructedWith(false);
        $this->shouldBeAnInstanceOf(AbstractCollectionStrategy::class);
    }

    public function it_accepts_a_custom_inflector(ClassMetadata $metadata)
    {
        $flour = new Ingredient('flour');
        $recipe = new Recipe([$flour]);

        $this->beConstructedWith(false, InflectorFactory::create()->build());
        $this->prepare($metadata, $recipe);

        $this->hydrate([new Ingredient('flour')], null)->toArray()->shouldBe([$flour]);
    }

    public function it_empties_the_collection_when_nothing_is_submitted(ClassMetadata $metadata)
    {
        $recipe = new Recipe([new Ingredient('flour'), new Ingredient('sugar')]);

        $this->beConstructedWith(false);
        $this->prepare($metadata, $recipe);

        $result = $this->hydrate([], null);
        $result->shouldBe($recipe->getIngredients());
        $result->count()->shouldBe(0);
    }

    public function it_fills_an_empty_collection(ClassMetadata $metadata)
    {
        $flour = new Ingredient('flour');
        $sugar = new Ingredient('sugar');
        $recipe = new Recipe();

        $this->beConstructedWith(true);
        $this->prepare($metadata, $recipe);

        $this->hydrate([$flour, $sugar], null)->toArray()->shouldBe([$flour, $sugar]);
    }

    public function it_leaves_an_unchanged_collection_alone(ClassMetadata $metadata)
    {
        $flour = new Ingredient('flour');
        $sugar = new Ingredient('sugar');
        $recipe = new Recipe([$flour, $sugar]);

        $this->beConstructedWith(false);
        $this->prepare($metadata, $recipe);

        $this->hydrate([new Ingredient('sugar'), new Ingredient('flour')], null)
            ->toArray()->shouldBe([$flour, $sugar]);
    }

    public function it_does_not_project_onto_newly_added_items(ClassMetadata $metadata)
    {
        $eggs = new Ingredient('eggs', 2);
        $recipe = new Recipe([new Ingredient('flour', 100)]);

        $this->beConstructedWith(true);
        $this->prepare($metadata, $recipe);
        $this->hydrate([$eggs], null);

        if ($eggs->getGrams() !== 2 || $recipe->getIngredients()->toArray() !== [1 => $eggs]) {
            throw new \RuntimeException('The added item should be stored as submitted.');
        }
    }

    public function it_rejects_submissions_it_cannot_identify(ClassMetadata $metadata)
    {
        $this->beConstructedWith(false);
        $this->prepare($metadata, new Recipe());

        $this->shouldThrow(\RuntimeException::class)->during('hydrate', [[new \stdClass()], null]);
    }
}

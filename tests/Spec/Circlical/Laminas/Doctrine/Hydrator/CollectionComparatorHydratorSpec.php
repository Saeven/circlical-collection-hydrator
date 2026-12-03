<?php

namespace Spec\Circlical\Laminas\Doctrine\Hydrator;

use Circlical\Laminas\Doctrine\Hydrator\CollectionComparatorHydrator;
use Doctrine\Inflector\InflectorFactory;
use Doctrine\Laminas\Hydrator\DoctrineObject;
use Doctrine\Persistence\ObjectManager;
use PhpSpec\ObjectBehavior;
use stdClass;

class CollectionComparatorHydratorSpec extends ObjectBehavior
{
    public function let(ObjectManager $objectManager)
    {
        $this->beConstructedWith($objectManager, function (array $data, object $object) {
            $built = new stdClass();
            $built->data = $data;
            $built->original = $object;

            return $built;
        });
    }

    public function it_is_a_doctrine_object_hydrator()
    {
        $this->shouldHaveType(CollectionComparatorHydrator::class);
        $this->shouldBeAnInstanceOf(DoctrineObject::class);
    }

    public function it_delegates_hydration_to_the_instantiation_closure()
    {
        $original = new stdClass();
        $result = $this->hydrate(['name' => 'flour'], $original);

        $result->data->shouldBe(['name' => 'flour']);
        $result->original->shouldBe($original);
    }

    public function it_can_be_built_by_reference_with_a_custom_inflector(ObjectManager $objectManager)
    {
        $this->beConstructedWith(
            $objectManager,
            fn (array $data, object $object) => $object,
            false,
            InflectorFactory::create()->build()
        );

        $original = new stdClass();
        $this->hydrate([], $original)->shouldBe($original);
    }

    public function it_does_not_consult_the_object_manager_when_hydrating(ObjectManager $objectManager)
    {
        $objectManager->getClassMetadata(\Prophecy\Argument::any())->shouldNotBeCalled();
        $this->hydrate(['id' => 1], new stdClass());
    }

    public function it_invokes_the_closure_once_per_hydration(ObjectManager $objectManager)
    {
        $calls = 0;
        $this->beConstructedWith($objectManager, function (array $data, object $object) use (&$calls) {
            $calls++;

            return $object;
        });

        $this->hydrate([], new stdClass());
        $this->hydrate([], new stdClass());

        if ($calls !== 2) {
            throw new \RuntimeException("Expected the closure to run twice, ran {$calls} times.");
        }
    }
}

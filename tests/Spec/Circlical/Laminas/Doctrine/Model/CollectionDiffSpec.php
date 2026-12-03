<?php

namespace Spec\Circlical\Laminas\Doctrine\Model;

use Doctrine\Common\Collections\ArrayCollection;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Spec\Circlical\Laminas\Doctrine\Resources\DualIdentity;
use Spec\Circlical\Laminas\Doctrine\Resources\Foo;
use Spec\Circlical\Laminas\Doctrine\Resources\Ingredient;
use Spec\Circlical\Laminas\Doctrine\Resources\RecipeIngredient;
use Spec\Circlical\Laminas\Doctrine\Resources\SampleUser;

include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/SampleUser.php';
include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/Foo.php';
include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/RecipeIngredient.php';
include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/Ingredient.php';
include_once getcwd() . '/tests/Spec/Circlical/Laminas/Doctrine/Resources/DualIdentity.php';

class CollectionDiffSpec extends ObjectBehavior
{
    public function it_can_deal_with_empty_collections()
    {
        $this->beConstructedWith([], []);
        $this->getShouldBeAdded()->count()->shouldBe(0);
        $this->getShouldBeRemoved()->count()->shouldBe(0);
    }

    public function it_can_add_single_elements(SampleUser $user)
    {
        $user->getId()->willReturn(1);
        $this->beConstructedWith([], [$user]);
        $this->getShouldBeAdded()->count()->shouldBe(1);
        $this->getShouldBeRemoved()->count()->shouldBe(0);
    }

    public function it_can_remove_single_elements(SampleUser $user)
    {
        $user->getId()->willReturn(1);
        $this->beConstructedWith([$user], []);
        $this->getShouldBeAdded()->count()->shouldBe(0);
        $this->getShouldBeRemoved()->count()->shouldBe(1);
    }

    public function it_can_remain_stable(SampleUser $user)
    {
        $user->getId()->willReturn(1);
        $this->beConstructedWith([$user], [$user]);
        $this->getShouldBeAdded()->count()->shouldBe(0);
        $this->getShouldBeRemoved()->count()->shouldBe(0);
    }

    public function it_works_when_both_collections_are_populated(SampleUser $a, SampleUser $b, SampleUser $c, SampleUser $d, SampleUser $e)
    {
        $a->getId()->willReturn(1);
        $b->getId()->willReturn(2);
        $c->getId()->willReturn(3);
        $d->getId()->willReturn(4);
        $e->getId()->willReturn(5);

        $this->beConstructedWith([$a, $b, $c], [$a, $c, $d, $e]);

        $added = $this->getShouldBeAdded();
        $added->contains($a)->shouldBe(false);
        $added->contains($b)->shouldBe(false);
        $added->contains($c)->shouldBe(false);
        $added->contains($d)->shouldBe(true);
        $added->contains($e)->shouldBe(true);

        $removed = $this->getShouldBeRemoved();
        $removed->contains($a)->shouldbe(false);
        $removed->contains($b)->shouldbe(true);
        $removed->contains($c)->shouldbe(false);
        $removed->contains($d)->shouldbe(false);
        $removed->contains($e)->shouldbe(false);
    }

    public function it_needs_the_interface_implementation_for_projection(Foo $newUserOne, Foo $newUserTwo)
    {
        $this->beConstructedWith([$newUserOne], [$newUserTwo], true);
        $this->shouldThrow(\RuntimeException::class)->duringInstantiation();
    }

    /**
     * @param RecipeIngredient $ingredientOne Simulates an entity that was hydrated from the EM + Doctrine
     * @param RecipeIngredient $similarIngredient Simulates an entity that was hydrated from form + Doctrine
     * @param RecipeIngredient $anotherIngredient Just another ingredient.
     */
    public function it_can_apply_projections(RecipeIngredient $ingredientOne, RecipeIngredient $similarIngredient, RecipeIngredient $anotherIngredient)
    {
        $ingredientOne->getDiffIdentifier()->willReturn('identifierOne');
        $similarIngredient->getDiffIdentifier()->willReturn('identifierOne');
        $anotherIngredient->getDiffIdentifier()->willReturn('somethingElse');

        $this->beConstructedWith([$ingredientOne], [$similarIngredient, $anotherIngredient], true);

        $ingredientOne->copyValuesFrom($similarIngredient)->shouldBeCalled();
        $this->getShouldBeAdded()->shouldHaveCount(1);
        $this->getShouldBeRemoved()->shouldHaveCount(0);
    }

    public function it_rejects_new_items_it_cannot_identify(SampleUser $user, Foo $unidentifiable)
    {
        $user->getId()->willReturn(1);
        $this->beConstructedWith([$user], [$unidentifiable]);
        $this->shouldThrow(\RuntimeException::class)->duringInstantiation();
    }

    public function it_reports_whether_anything_changed(SampleUser $a, SampleUser $b)
    {
        $a->getId()->willReturn(1);
        $b->getId()->willReturn(2);

        $this->beConstructedWith([$a], [$a]);
        $this->containsChanges()->shouldBe(false);
    }

    public function it_reports_additions_as_changes(SampleUser $a, SampleUser $b)
    {
        $a->getId()->willReturn(1);
        $b->getId()->willReturn(2);

        $this->beConstructedWith([$a], [$a, $b]);
        $this->containsChanges()->shouldBe(true);
    }

    public function it_reports_removals_as_changes(SampleUser $a)
    {
        $a->getId()->willReturn(1);

        $this->beConstructedWith([$a], []);
        $this->containsChanges()->shouldBe(true);
    }

    public function it_hands_each_removal_and_addition_to_the_callbacks(SampleUser $a, SampleUser $b, SampleUser $c)
    {
        $a->getId()->willReturn(1);
        $b->getId()->willReturn(2);
        $c->getId()->willReturn(3);
        $this->beConstructedWith([$a, $b], [$b, $c]);

        $removed = [];
        $added = [];

        $this->processRemovals(function ($item) use (&$removed) {
            $removed[] = $item;
        })->shouldReturn($this);

        $this->processAdditions(function ($item) use (&$added) {
            $added[] = $item;
        })->shouldReturn($this);

        if ($removed !== [$a->getWrappedObject()] || $added !== [$c->getWrappedObject()]) {
            throw new \RuntimeException('Callbacks did not receive the expected items.');
        }
    }

    public function it_exposes_its_results_as_array_collections()
    {
        $this->beConstructedWith([], []);
        $this->getShouldBeAdded()->shouldBeAnInstanceOf(ArrayCollection::class);
        $this->getShouldBeRemoved()->shouldBeAnInstanceOf(ArrayCollection::class);
    }

    public function it_keeps_the_existing_instance_when_a_different_instance_shares_its_id()
    {
        $existing = new SampleUser(7);
        $submitted = new SampleUser(7);

        $this->beConstructedWith([$existing], [$submitted]);
        $this->getShouldBeAdded()->shouldHaveCount(0);
        $this->getShouldBeRemoved()->shouldHaveCount(0);
        $this->containsChanges()->shouldBe(false);
    }

    public function it_returns_the_exact_instances_that_were_added_and_removed()
    {
        $kept = new SampleUser(1);
        $dropped = new SampleUser(2);
        $incoming = new SampleUser(3);

        $this->beConstructedWith([$kept, $dropped], [new SampleUser(1), $incoming]);
        $this->getShouldBeAdded()->toArray()->shouldBe([$incoming]);
        $this->getShouldBeRemoved()->toArray()->shouldBe([$dropped]);
    }

    public function it_does_not_project_unless_asked_to(RecipeIngredient $existing, RecipeIngredient $submitted)
    {
        $existing->getDiffIdentifier()->willReturn('same');
        $submitted->getDiffIdentifier()->willReturn('same');
        $existing->copyValuesFrom(Argument::any())->shouldNotBeCalled();
        $submitted->copyValuesFrom(Argument::any())->shouldNotBeCalled();

        $this->beConstructedWith([$existing], [$submitted]);
        $this->containsChanges()->shouldBe(false);
    }

    public function it_does_not_project_by_default(RecipeIngredient $existing, RecipeIngredient $submitted)
    {
        $existing->getDiffIdentifier()->willReturn('same');
        $submitted->getDiffIdentifier()->willReturn('same');
        $existing->copyValuesFrom(Argument::any())->shouldNotBeCalled();

        $this->beConstructedWith([$existing], [$submitted]);
        $this->getWrappedObject();
    }

    public function it_only_projects_onto_retained_items(
        RecipeIngredient $retained,
        RecipeIngredient $retainedSubmission,
        RecipeIngredient $removed,
        RecipeIngredient $added
    ) {
        $retained->getDiffIdentifier()->willReturn('retained');
        $retainedSubmission->getDiffIdentifier()->willReturn('retained');
        $removed->getDiffIdentifier()->willReturn('removed');
        $added->getDiffIdentifier()->willReturn('added');

        $retained->copyValuesFrom($retainedSubmission)->shouldBeCalledOnce();
        $removed->copyValuesFrom(Argument::any())->shouldNotBeCalled();
        $added->copyValuesFrom(Argument::any())->shouldNotBeCalled();
        $retainedSubmission->copyValuesFrom(Argument::any())->shouldNotBeCalled();

        $this->beConstructedWith([$retained, $removed], [$retainedSubmission, $added], true);
        $this->getShouldBeAdded()->toArray()->shouldBe([$added]);
        $this->getShouldBeRemoved()->toArray()->shouldBe([$removed]);
    }

    public function it_projects_real_values_onto_the_retained_instance()
    {
        $flour = new Ingredient('flour', 100);
        $this->beConstructedWith([$flour], [new Ingredient('flour', 300)], true);
        $this->containsChanges()->shouldBe(false);

        if ($flour->getGrams() !== 300) {
            throw new \RuntimeException('Projection did not copy values onto the retained instance.');
        }
    }

    public function it_prefers_the_diff_identifier_over_get_id()
    {
        // Same getId(), different diff identifiers: must be treated as different items.
        $old = new DualIdentity('alpha', 1);
        $new = new DualIdentity('beta', 1);

        $this->beConstructedWith([$old], [$new]);
        $this->getShouldBeAdded()->toArray()->shouldBe([$new]);
        $this->getShouldBeRemoved()->toArray()->shouldBe([$old]);
    }

    public function it_matches_on_the_diff_identifier_even_when_get_id_differs()
    {
        $this->beConstructedWith([new DualIdentity('alpha', 1)], [new DualIdentity('alpha', 2)]);
        $this->containsChanges()->shouldBe(false);
    }

    public function it_can_compare_interface_and_get_id_objects_side_by_side()
    {
        $user = new SampleUser(1);
        $ingredient = new Ingredient('flour');
        $newUser = new SampleUser(2);

        $this->beConstructedWith([$user, $ingredient], [new Ingredient('flour'), $newUser]);
        $this->getShouldBeAdded()->toArray()->shouldBe([$newUser]);
        $this->getShouldBeRemoved()->toArray()->shouldBe([$user]);
    }

    public function it_rejects_existing_items_it_cannot_identify(Foo $unidentifiable)
    {
        $this->beConstructedWith([$unidentifiable], []);
        $this->shouldThrow(\RuntimeException::class)->duringInstantiation();
    }

    public function it_explains_why_it_rejects_an_item(Foo $unidentifiable)
    {
        $this->beConstructedWith([], [$unidentifiable]);
        $this->shouldThrow(new \RuntimeException(
            'The comparator needs for your object to implement CollectionDiffInterface, or have a getId method.'
        ))->duringInstantiation();
    }

    public function it_does_not_invoke_callbacks_when_nothing_changed()
    {
        $this->beConstructedWith([new SampleUser(1)], [new SampleUser(1)]);

        $calls = 0;
        $count = function () use (&$calls) {
            $calls++;
        };

        $this->processRemovals($count)->shouldReturn($this);
        $this->processAdditions($count)->shouldReturn($this);

        if ($calls !== 0) {
            throw new \RuntimeException('Callbacks should not run when nothing changed.');
        }
    }

    public function it_invokes_callbacks_once_per_item()
    {
        $this->beConstructedWith(
            [new SampleUser(1), new SampleUser(2), new SampleUser(3)],
            [new SampleUser(4), new SampleUser(5)]
        );

        $removed = 0;
        $added = 0;
        $this->processRemovals(function () use (&$removed) {
            $removed++;
        });
        $this->processAdditions(function () use (&$added) {
            $added++;
        });

        if ($removed !== 3 || $added !== 2) {
            throw new \RuntimeException("Expected 3 removals and 2 additions, got {$removed} and {$added}.");
        }
    }
}

<?php

use Illuminate\Support\Facades\Schema;
use Rushing\PermissionCascade\Tests\Fixtures\Gadget;
use Rushing\PermissionCascade\Tests\Fixtures\User;

it('does not query the userable relation when no actor is authenticated', function () {
    Schema::connection('testing')->drop('userables');

    expect(Schema::connection('testing')->hasTable('userables'))->toBeFalse();

    $gadget = Gadget::create(['name' => 'System-owned']);

    expect($gadget->exists)->toBeTrue();
});

it('syncs the authenticated actor when creating a model with no owner', function () {
    $actor = User::create(['name' => 'Actor', 'email' => 'actor@example.test']);
    $this->actingAs($actor);

    $gadget = Gadget::create(['name' => 'Actor-owned']);

    expect($gadget->fresh()->user()->pluck('users.id')->all())->toBe([$actor->id]);
});

it('preserves an existing owner when a different actor saves the model', function () {
    $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.test']);
    $other = User::create(['name' => 'Other', 'email' => 'other@example.test']);
    $this->actingAs($owner);

    $created = Gadget::create(['name' => 'Owned']);
    $gadget = Gadget::query()->findOrFail($created->id);

    $this->actingAs($other);
    $gadget->name = 'Updated';
    $gadget->save();

    expect($gadget->fresh()->user()->pluck('users.id')->all())->toBe([$owner->id]);
});

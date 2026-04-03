<?php

/**
 * Modal Interaction Tests
 *
 * These tests verify the behavior of modal components through HTTP request/response cycles.
 * Since this is an Inertia application, we test the server-side behavior that underlies
 * the modal interactions (form submissions, confirmations, error handling).
 *
 * The actual modal UI components (BaseModal, ConfirmModal, FormModal) are Vue components
 * that should be tested separately with a JavaScript testing framework like Vitest.
 *
 * Test coverage:
 * - ConfirmModal: Delete organization confirmation flow
 * - FormModal: Create organization form submission with validation
 * - Loading states: Request processing behavior
 * - Error handling: Validation errors returned to modal forms
 */

use App\Models\Organization;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Helper function to create an organization without using the factory
 * (avoids OrganizationType factory issues with schema mismatch)
 */
function createOrganization(array $attributes = []): Organization
{
    return Organization::create(array_merge([
        'name' => 'Test Organization',
        'slug' => 'test-organization-'.uniqid(),
        'is_active' => true,
    ], $attributes));
}

/**
 * Helper function to create an organization with an owner
 */
function createOrganizationWithOwner(User $user, array $attributes = []): Organization
{
    $organization = createOrganization($attributes);
    $organization->users()->attach($user->id, ['role' => 'owner']);
    $user->update(['active_organization_id' => $organization->id]);

    return $organization;
}

/*
|--------------------------------------------------------------------------
| ConfirmModal Tests (Delete Organization)
|--------------------------------------------------------------------------
|
| Tests for the ConfirmModal component used in DeleteOrganizationModal.
| Verifies the delete confirmation flow, authorization, and redirects.
|
*/

describe('ConfirmModal - Delete Organization', function () {
    it('allows owner to delete their organization', function () {
        $user = User::factory()->create();
        $organization = createOrganizationWithOwner($user, ['name' => 'My Org']);

        $response = $this->actingAs($user)
            ->delete(route('org.destroy', $organization));

        $response->assertRedirect(route('organizations.index'));
        $response->assertSessionHas('success', 'Organisation deleted successfully.');

        $this->assertDatabaseMissing('organizations', [
            'id' => $organization->id,
        ]);
    });

    it('clears active organization when deleting the active one', function () {
        $user = User::factory()->create();
        $organization = createOrganizationWithOwner($user);

        $this->actingAs($user)
            ->delete(route('org.destroy', $organization));

        $user->refresh();
        expect($user->active_organization_id)->toBeNull();
    });

    it('prevents non-owners from deleting organizations', function () {
        $user = User::factory()->create();
        $organization = createOrganization();
        $organization->users()->attach($user->id, ['role' => 'admin']);
        $user->update(['active_organization_id' => $organization->id]);

        // The org.owner middleware should prevent this with 403
        $response = $this->actingAs($user)
            ->delete(route('org.destroy', $organization));

        $response->assertForbidden();

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
        ]);
    });

    it('prevents members from deleting organizations', function () {
        $user = User::factory()->create();
        $organization = createOrganization();
        $organization->users()->attach($user->id, ['role' => 'member']);
        $user->update(['active_organization_id' => $organization->id]);

        $response = $this->actingAs($user)
            ->delete(route('org.destroy', $organization));

        $response->assertForbidden();

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
        ]);
    });

    it('prevents unauthenticated users from deleting organizations', function () {
        $organization = createOrganization();

        $response = $this->delete(route('org.destroy', $organization));

        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
        ]);
    });

    it('returns 404 for non-existent organizations', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->delete(route('org.destroy', ['organization' => 'non-existent-slug']));

        $response->assertNotFound();
    });
});

/*
|--------------------------------------------------------------------------
| FormModal Tests (Create Organization)
|--------------------------------------------------------------------------
|
| Tests for the FormModal component used in CreateOrganizationModal.
| Verifies form submission, validation errors, and successful creation.
|
*/

describe('FormModal - Create Organization', function () {
    it('can render the organizations index page', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('organizations.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('organization/Index'));
    });

    it('can create a new organization with valid data', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'Test Organization',
                'organization_type' => 'company',
                'description' => 'A test organization description',
            ]);

        $organization = Organization::where('name', 'Test Organization')->first();

        expect($organization)->not->toBeNull();
        expect($organization->slug)->toContain('test-organization');

        $response->assertRedirect(route('org.dashboard', $organization));
        $response->assertSessionHas('success', 'Organisation created successfully!');
    });

    it('attaches creator as owner of new organization', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'My New Organization',
                'organization_type' => 'company',
            ]);

        $organization = Organization::where('name', 'My New Organization')->first();

        expect($organization->users)->toHaveCount(1);
        expect($organization->users->first()->id)->toBe($user->id);
        expect($organization->users->first()->pivot->role)->toBe('owner');
    });

    it('sets new organization as active organization', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'Active Org Test',
                'organization_type' => 'non-profit',
            ]);

        $organization = Organization::where('name', 'Active Org Test')->first();
        $user->refresh();

        expect($user->active_organization_id)->toBe($organization->id);
    });

    it('validates required name field', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => '',
                'organization_type' => 'company',
            ]);

        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('organizations', 0);
    });

    it('validates required organization_type field', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'Valid Name',
            ]);

        $response->assertSessionHasErrors(['organization_type']);
    });

    it('validates organization_type must be valid option', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'Valid Name',
                'organization_type' => 'invalid-type',
            ]);

        $response->assertSessionHasErrors(['organization_type']);
    });

    it('validates name maximum length', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => str_repeat('a', 256),
                'organization_type' => 'company',
            ]);

        $response->assertSessionHasErrors(['name']);
    });

    it('generates unique slugs for organizations with same name', function () {
        $user = User::factory()->create();

        // Create first organization
        $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'Duplicate Name',
                'organization_type' => 'company',
            ]);

        // Create second organization with same name
        $this->actingAs($user)
            ->post(route('organizations.store'), [
                'name' => 'Duplicate Name',
                'organization_type' => 'company',
            ]);

        $organizations = Organization::where('name', 'Duplicate Name')->get();

        expect($organizations)->toHaveCount(2);
        expect($organizations[0]->slug)->not->toBe($organizations[1]->slug);
    });

    it('prevents unauthenticated users from creating organizations', function () {
        $response = $this->post(route('organizations.store'), [
            'name' => 'Unauthorized Org',
            'organization_type' => 'company',
        ]);

        $response->assertRedirect(route('login'));

        $this->assertDatabaseMissing('organizations', [
            'name' => 'Unauthorized Org',
        ]);
    });
});

/*
|--------------------------------------------------------------------------
| Modal State Management Tests
|--------------------------------------------------------------------------
|
| Tests verifying proper behavior of modal-related state management,
| including organization switching and active state handling.
|
*/

describe('Modal State Management', function () {
    it('can switch active organization', function () {
        $user = User::factory()->create();

        $org1 = createOrganization(['name' => 'First Org']);
        $org1->users()->attach($user->id, ['role' => 'owner']);

        $org2 = createOrganization(['name' => 'Second Org']);
        $org2->users()->attach($user->id, ['role' => 'member']);

        $user->update(['active_organization_id' => $org1->id]);

        $response = $this->actingAs($user)
            ->post(route('organizations.set-active', $org2));

        $user->refresh();
        expect($user->active_organization_id)->toBe($org2->id);

        $response->assertRedirect(route('org.events.index', $org2));
        $response->assertSessionHas('success', "Switched to {$org2->name}");
    });

    it('updates last_accessed_at when switching organization', function () {
        $user = User::factory()->create();

        $organization = createOrganization();
        $organization->users()->attach($user->id, [
            'role' => 'member',
            'last_accessed_at' => now()->subDays(7),
        ]);

        $this->actingAs($user)
            ->post(route('organizations.set-active', $organization));

        $pivot = $user->organizations()
            ->where('organization_id', $organization->id)
            ->first()
            ->pivot;

        expect($pivot->last_accessed_at->isToday())->toBeTrue();
    });

    it('prevents switching to organization user does not belong to', function () {
        $user = User::factory()->create();
        $organization = createOrganization();
        // User is NOT attached to this organization

        $response = $this->actingAs($user)
            ->post(route('organizations.set-active', $organization));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'You do not belong to this organization.');
    });

    it('lists all user organizations on index page', function () {
        $user = User::factory()->create();

        $org1 = createOrganization(['name' => 'First Org']);
        $org1->users()->attach($user->id, ['role' => 'owner']);

        $org2 = createOrganization(['name' => 'Second Org']);
        $org2->users()->attach($user->id, ['role' => 'admin']);

        $org3 = createOrganization(['name' => 'Third Org']);
        $org3->users()->attach($user->id, ['role' => 'member']);

        $response = $this->actingAs($user)
            ->get(route('organizations.index'));

        $response->assertInertia(fn ($page) => $page
            ->component('organization/Index')
            ->has('organizations', 3)
        );
    });
});

/*
|--------------------------------------------------------------------------
| Error Handling Tests
|--------------------------------------------------------------------------
|
| Tests verifying proper error handling that affects modal behavior,
| including validation errors and authorization failures.
|
*/

describe('Modal Error Handling', function () {
    it('returns validation errors back to form modal', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('organizations.index'))
            ->post(route('organizations.store'), [
                'name' => '', // Invalid - empty
                'organization_type' => 'company',
            ]);

        $response->assertRedirect(route('organizations.index'));
        $response->assertSessionHasErrors(['name']);
    });

    it('returns multiple validation errors when multiple fields invalid', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('organizations.index'))
            ->post(route('organizations.store'), [
                'name' => '', // Invalid - empty
                'organization_type' => 'invalid', // Invalid type
                'logo_url' => 'not-a-url', // Invalid URL
            ]);

        $response->assertSessionHasErrors(['name', 'organization_type', 'logo_url']);
        // Inertia will preserve the input and errors for the form to redisplay
    });

    it('handles concurrent organization deletion gracefully', function () {
        $user = User::factory()->create();
        $organization = createOrganizationWithOwner($user);
        $slug = $organization->slug;

        // Simulate organization already being deleted
        $organization->delete();

        $response = $this->actingAs($user)
            ->delete(route('org.destroy', ['organization' => $slug]));

        $response->assertNotFound();
    });
});

/*
|--------------------------------------------------------------------------
| Authentication & Authorization Flow Tests
|--------------------------------------------------------------------------
|
| Tests for authentication and authorization flows that modals depend on.
|
*/

describe('Modal Authentication Flows', function () {
    it('redirects to login for unauthenticated modal actions', function () {
        $organization = createOrganization();

        $this->get(route('organizations.index'))
            ->assertRedirect(route('login'));

        $this->post(route('organizations.store'), ['name' => 'Test', 'organization_type' => 'company'])
            ->assertRedirect(route('login'));

        $this->delete(route('org.destroy', $organization))
            ->assertRedirect(route('login'));
    });

    it('redirects users with incomplete onboarding away from organization pages', function () {
        $user = User::factory()->onboardingIncomplete()->create();

        $response = $this->actingAs($user)
            ->get(route('organizations.index'));

        $response->assertRedirect(route('onboarding.basic'));
    });
});

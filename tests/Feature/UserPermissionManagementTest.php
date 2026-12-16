<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['fname' => 'Ana', 'lname' => 'Zamora']);
        $this->records = User::factory()->medicalRecords()->create(['fname' => 'Rosa', 'lname' => 'Cruz', 'username' => 'rcruz']);
    }

    /** What Medical Records holds by default, minus and plus some. */
    private function permissions(array $without = [], array $with = []): array
    {
        return array_values(array_merge(array_diff([
            'requests.view_all', 'requests.process', 'requests.decide', 'requests.reopen', 'documents.manage',
            'documents.restrict', 'access.extend', 'access.revoke',
        ], $without), $with));
    }

    private function save(User $user, array $permissions)
    {
        return $this->put("/admin/users/{$user->id}/permissions", ['permissions' => $permissions]);
    }

    public function test_the_list_shows_only_dms_users_and_can_be_filtered(): void
    {
        User::factory()->create(['lname' => 'Outsider']);
        $this->actingAs($this->admin);

        $this->get('/admin/users')->assertInertia(fn ($page) => $page->component('Admin/Users')
            ->has('users.data', 2)
            ->where('users.data.0.id', $this->records->id)
            ->missing('users.data.0.password')
            ->missing('users.data.0.username'));
        $this->get('/admin/users?search=rosa+cruz')->assertInertia(fn ($page) => $page->has('users.data', 1));
        $this->get('/admin/users?search=%25')->assertInertia(fn ($page) => $page->has('users.data', 0));
        $this->get('/admin/users?role=doctor')->assertInertia(fn ($page) => $page->has('users.data', 0));
    }

    public function test_admin_revokes_and_grants_permissions_and_only_differences_are_stored(): void
    {
        $this->actingAs($this->admin);
        $this->save($this->records, $this->permissions(['requests.decide'], ['document_categories.manage']))->assertSessionHas('success');

        $this->assertFalse($this->records->can('requests.decide'));
        $this->assertTrue($this->records->can('document_categories.manage'));
        $this->assertTrue($this->records->can('documents.manage'));
        $this->assertDatabaseCount('user_permissions', 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'permissions.updated', 'entity_id' => $this->records->id, 'user_id' => $this->admin->id]);

        // Back to the role's defaults: nothing is left stored.
        $this->save($this->records, $this->permissions())->assertSessionHas('success');
        $this->assertDatabaseCount('user_permissions', 0);
        $this->assertTrue($this->records->can('requests.decide'));
    }

    public function test_every_permission_can_be_removed(): void
    {
        $this->actingAs($this->admin);
        $this->save($this->records, [])->assertSessionHas('success');

        $this->assertFalse($this->records->can('documents.manage'));
        $this->assertSame(8, UserPermission::where('type', 'revoke')->count());
    }

    public function test_permissions_outside_the_role_are_refused(): void
    {
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAs($this->admin);

        $this->save($otherAdmin, ['documents.manage'])->assertSessionHasErrors('permissions.0');
        $this->save($this->records, ['documents.access'])->assertSessionHasErrors('permissions.0');
        $this->save($this->records, ['made.up'])->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseCount('user_permissions', 0);
    }

    public function test_an_admin_cannot_change_their_own_permissions(): void
    {
        $this->actingAs($this->admin);
        $this->save($this->admin, [])->assertSessionHas('error');

        $this->assertTrue($this->admin->can('permissions.manage'));
    }

    public function test_people_without_a_dms_role_cannot_be_edited(): void
    {
        $this->actingAs($this->admin);
        $this->save(User::factory()->create(), [])->assertNotFound();
    }

    public function test_others_cannot_see_or_change_permissions(): void
    {
        foreach ([$this->records, User::factory()->doctor()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/users')->assertForbidden();
            $this->save($this->records, [])->assertForbidden();
        }

        $this->assertDatabaseCount('user_permissions', 0);
    }
}

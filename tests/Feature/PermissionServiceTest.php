<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function override(User $user, Permission $permission, string $type): void
    {
        UserPermission::create(['user_id' => $user->id, 'permission' => $permission->value, 'type' => $type, 'updated_by' => 1]);
    }

    public function test_roles_have_their_default_permissions(): void
    {
        $doctor = User::factory()->doctor()->create();
        $records = User::factory()->medicalRecords()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($doctor->can('requests.create'));
        $this->assertFalse($doctor->can('requests.decide'));
        $this->assertTrue($records->can('documents.manage'));
        $this->assertFalse($records->can('settings.manage'));
        $this->assertTrue($admin->can('settings.manage'));
        $this->assertFalse($admin->can('documents.manage'));
        $this->assertFalse(User::factory()->create()->can('requests.create'));
        $this->assertFalse(User::factory()->doctor()->inactive()->create()->can('requests.create'));
    }

    public function test_a_permission_can_be_revoked_or_granted_per_user(): void
    {
        $records = User::factory()->medicalRecords()->create();
        $this->override($records, Permission::RequestsDecide, UserPermission::REVOKE);
        $this->override($records, Permission::CategoriesManage, UserPermission::GRANT);

        $this->assertFalse($records->can('requests.decide'));
        $this->assertTrue($records->can('document_categories.manage'));
    }

    public function test_a_grant_cannot_give_an_administrator_document_access(): void
    {
        $admin = User::factory()->admin()->create();
        $this->override($admin, Permission::DocumentsManage, UserPermission::GRANT);
        $this->override($admin, Permission::DocumentsAccess, UserPermission::GRANT);

        $this->assertFalse($admin->can('documents.manage'));
        $this->assertFalse($admin->can('documents.access'));
    }
}

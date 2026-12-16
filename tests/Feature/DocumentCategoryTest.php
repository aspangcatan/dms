<?php

namespace Tests\Feature;

use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentCategoryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/document-categories';

    private function payload(array $changes = []): array
    {
        return $changes + ['name' => 'Laboratory Results', 'description' => null, 'access_days' => 5, 'is_active' => true];
    }

    private function asAdmin(): self
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_sees_the_list(): void
    {
        DocumentCategory::factory()->create(['name' => 'Clinical Abstract', 'access_days' => 3]);

        $this->asAdmin()->get(self::URL)->assertInertia(fn ($page) => $page
            ->component('Admin/DocumentCategories')
            ->where('categories.0.name', 'Clinical Abstract')
            ->where('categories.0.access_days', 3)
            ->where('categories.0.can_delete', true));
    }

    public function test_admin_adds_and_edits_a_category(): void
    {
        $this->asAdmin()->post(self::URL, $this->payload())->assertSessionHasNoErrors();
        $category = DocumentCategory::firstWhere('name', 'Laboratory Results');
        $this->assertSame(5, $category->access_days);

        // Saving under its own name must not count as a duplicate.
        $this->put(self::URL . "/{$category->id}", $this->payload(['access_days' => 10]))->assertSessionHasNoErrors();
        $this->assertSame(10, $category->fresh()->access_days);

        $this->assertDatabaseHas('audit_logs', ['action' => 'category.created', 'entity_id' => $category->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.updated', 'entity_id' => $category->id]);
    }

    public function test_days_must_be_within_the_system_maximum(): void
    {
        $this->asAdmin();

        foreach ([0, -1, 31, 'abc', null] as $days) {
            $this->post(self::URL, $this->payload(['access_days' => $days]))->assertSessionHasErrors('access_days');
        }

        SystemSetting::create(['setting_key' => 'max_access_days', 'setting_value' => 60]);
        $this->post(self::URL, $this->payload(['access_days' => 31]))->assertSessionHasNoErrors();
    }

    public function test_names_are_required_and_unique(): void
    {
        DocumentCategory::factory()->create(['name' => 'Laboratory Results']);

        $this->asAdmin()->post(self::URL, $this->payload())->assertSessionHasErrors('name');
        $this->post(self::URL, $this->payload(['name' => '']))->assertSessionHasErrors('name');
    }

    public function test_only_an_unused_category_can_be_deleted(): void
    {
        $unused = DocumentCategory::factory()->create();
        $used = DocumentRequest::factory()->create()->category;

        $this->asAdmin()->delete(self::URL . "/{$unused->id}")->assertSessionHas('success');
        $this->delete(self::URL . "/{$used->id}")->assertSessionHas('error');

        $this->assertModelMissing($unused);
        $this->assertModelExists($used);
    }

    public function test_doctors_and_medical_records_cannot_manage_categories(): void
    {
        $category = DocumentCategory::factory()->create();

        foreach (['doctor', 'medicalRecords'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());
            $this->get(self::URL)->assertForbidden();
            $this->post(self::URL, $this->payload())->assertForbidden();
            $this->put(self::URL . "/{$category->id}", $this->payload())->assertForbidden();
            $this->delete(self::URL . "/{$category->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('document_categories', 1);
    }
}

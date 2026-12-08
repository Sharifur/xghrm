<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role = Admin::ROLE_ADMIN): Admin
    {
        return Admin::create([
            'name' => 'Test ' . $role,
            'username' => 'test_' . str_replace('-', '_', $role) . '_' . uniqid(),
            'email' => 'test_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    public function test_admin_can_view_admins_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->get('/admin-home/admins/all')
            ->assertOk();
    }

    public function test_project_manager_cannot_view_or_manage_admins(): void
    {
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);

        $this->actingAs($pm, 'admin')->get('/admin-home/admins/all')->assertForbidden();
        $this->actingAs($pm, 'admin')->post('/admin-home/admins/new', [])->assertForbidden();
        $this->actingAs($pm, 'admin')->post('/admin-home/admins/role', [])->assertForbidden();
        $this->actingAs($pm, 'admin')->post('/admin-home/admins/password', [])->assertForbidden();
        $this->actingAs($pm, 'admin')->post('/admin-home/admins/delete', [])->assertForbidden();
    }

    public function test_admin_can_create_project_manager(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin-home/admins/new', [
            'name' => 'New Project Manager',
            'username' => 'new_pm',
            'email' => 'new_pm@example.com',
            'mobile' => '01700000000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => Admin::ROLE_PROJECT_MANAGER,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created = Admin::where('username', 'new_pm')->firstOrFail();

        $this->assertSame(Admin::ROLE_PROJECT_MANAGER, $created->role);
        $this->assertTrue(Hash::check('password123', $created->password));
    }

    public function test_admin_can_change_another_admin_role(): void
    {
        $admin = $this->admin();
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);

        $this->actingAs($admin, 'admin')->post('/admin-home/admins/role', [
            'id' => $pm->id,
            'role' => Admin::ROLE_ADMIN,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(Admin::ROLE_ADMIN, $pm->fresh()->role);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin-home/admins/role', [
            'id' => $admin->id,
            'role' => Admin::ROLE_PROJECT_MANAGER,
        ])->assertSessionHasErrors('role');

        $this->assertSame(Admin::ROLE_ADMIN, $admin->fresh()->role);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin-home/admins/delete', [
            'id' => $admin->id,
        ])->assertSessionHasErrors('admin');

        $this->assertDatabaseHas('admins', ['id' => $admin->id]);
    }

    public function test_admin_can_reset_another_admin_password(): void
    {
        $admin = $this->admin();
        $pm = $this->admin(Admin::ROLE_PROJECT_MANAGER);

        $this->actingAs($admin, 'admin')->post('/admin-home/admins/password', [
            'id' => $pm->id,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpassword123', $pm->fresh()->password));
    }
}

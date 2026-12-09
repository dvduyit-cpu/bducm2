<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PersonalMenuOrderTest extends TestCase
{
    private User $first;
    private User $second;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach ([
            '2026_07_13_000001_create_personnels_table.php',
            '2026_07_13_000002_create_roles_table.php',
            '2026_07_13_000003_create_users_table.php',
        ] as $file) (require database_path('migrations/'.$file))->up();
        $migration = glob(database_path('migrations/*create_user_preferences_table.php'));
        (require $migration[0])->up();
        $role = Role::create(['code' => 'admin', 'name' => 'Admin', 'is_system' => true]);
        foreach (['first', 'second'] as $name) {
            $this->{$name} = User::create([
                'role_id' => $role->id, 'name' => $name, 'email' => $name.'@example.test',
                'password' => 'test-password-123', 'active' => true, 'must_change_password' => false,
            ]);
        }
    }

    public function test_menu_order_is_saved_only_for_the_authenticated_account_and_can_be_reset(): void
    {
        $groups = [['key' => 'Công việc', 'items' => ['/plans', '/welcome']]];
        $this->actingAs($this->first)->putJson(route('personal-settings.menu-order'), [
            'groups' => $groups, 'user_id' => $this->second->id,
        ])->assertOk();
        $this->assertSame($groups, json_decode($this->first->preferences()->where('key', 'menu_order')->value('value'), true)['groups']);
        $this->assertSame(0, $this->second->preferences()->count());

        $this->actingAs($this->second)->putJson(route('personal-settings.menu-order'), [
            'groups' => [['key' => 'Tổng quan', 'items' => ['/dashboard']]],
        ])->assertOk();
        $this->actingAs($this->first)->putJson(route('personal-settings.menu-order'), ['groups' => []])->assertOk();
        $this->assertSame([], json_decode($this->first->preferences()->where('key', 'menu_order')->value('value'), true)['groups']);
        $this->assertStringContainsString('/dashboard', $this->second->preferences()->where('key', 'menu_order')->value('value'));
    }

    public function test_invalid_or_duplicate_menu_entries_are_rejected(): void
    {
        $this->actingAs($this->first)->putJson(route('personal-settings.menu-order'), [
            'groups' => [['key' => 'Tổng quan', 'items' => ['/welcome', '/welcome']]],
        ])->assertUnprocessable();
        $this->putJson(route('personal-settings.menu-order'), ['groups' => 'invalid'])->assertUnprocessable();
        $this->assertSame(0, $this->first->preferences()->count());
    }

    public function test_guest_cannot_save_menu_preferences(): void
    {
        $this->putJson(route('personal-settings.menu-order'), ['groups' => []])->assertUnauthorized();
    }
}

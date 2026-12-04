<?php

namespace Database\Seeders;

use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('INITIAL_ADMIN_EMAIL'));
        $password = (string) env('INITIAL_ADMIN_PASSWORD');
        $name = trim((string) env('INITIAL_ADMIN_NAME', 'Admin'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || Str::length($password) < 12) {
            throw new RuntimeException('Set INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD (at least 12 characters).');
        }

        DB::transaction(function () use ($email, $password, $name): void {
            $this->call(RolesAndPermissionsSeeder::class);

            $role = Role::firstOrCreate(['code' => 'admin'], [
                'name' => 'Admin', 'description' => 'System administrator', 'is_system' => true,
            ]);
            $user = User::withTrashed()->firstOrNew(['email' => $email]);
            $personnel = $user->personnel ?? Personnel::withTrashed()->firstOrNew(['email' => $email]);

            if (! $personnel->exists) {
                $personnel->fill([
                    'code' => 'ADM-'.Str::upper(Str::random(12)),
                    'name' => $name, 'normalized_name' => Str::ascii(Str::lower($name)),
                    'type' => 'admin', 'position' => 'Admin', 'default_kpi' => 0,
                    'has_kpi' => false, 'payment_type' => 'none', 'payment_value' => 0,
                ]);
            }
            $personnel->active = true;
            $personnel->deleted_at = null;
            $personnel->save();

            $user->fill([
                'personnel_id' => $personnel->id, 'role_id' => $role->id,
                'name' => $user->exists ? $user->name : $name, 'email' => $email,
                'password' => Hash::make($password), 'active' => true,
                'must_change_password' => false,
            ]);
            $user->deleted_at = null;
            $user->save();

            if (! $user->isAdmin() || ! Hash::check($password, $user->fresh()->password)) {
                throw new RuntimeException('Admin account verification failed.');
            }
        });

        $this->command?->info("Admin account verified: {$email}");
    }
}

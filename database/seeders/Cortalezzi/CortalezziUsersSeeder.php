<?php

namespace Database\Seeders\Cortalezzi;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CortalezziUsersSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [
            'administrador' => Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']),
            'recepcionista' => Role::firstOrCreate(['name' => 'recepcionista', 'guard_name' => 'web']),
            'médico' => Role::firstOrCreate(['name' => 'médico', 'guard_name' => 'web']),
            'supervisor' => Role::firstOrCreate(['name' => 'supervisor', 'guard_name' => 'web']),
        ];

        $count = $this->readDataChunks('users.jsonl.gz', 100, function (array $rows) use ($roles) {
            foreach ($rows as $row) {
                $userRoles = $row['roles'] ?? ['recepcionista'];
                unset($row['roles']);

                // Guard against email collision with an existing user of a different ID
                $collision = DB::table('users')
                    ->where('email', $row['email'])
                    ->where('id', '!=', $row['id'])
                    ->exists();

                if ($collision) {
                    $row['email'] = "legacy_{$row['id']}_{$row['email']}";
                }

                DB::table('users')->upsert(
                    [$row],
                    ['id'],
                    ['name', 'email', 'password', 'remember_token', 'updated_at']
                );

                $user = User::find($row['id']);
                if ($user) {
                    foreach ($userRoles as $roleName) {
                        if (isset($roles[$roleName]) && !$user->hasRole($roles[$roleName])) {
                            $user->assignRole($roles[$roleName]);
                        }
                    }
                }
            }
        });

        $this->logInfo("CortalezziUsersSeeder: {$count} usuarios cargados.");
    }
}

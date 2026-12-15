<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('user_roles')
            ->where('is_builtin', true)
            ->whereIn('slug', ['super_admin', 'hrd', 'direktur'])
            ->get(['id_role', 'permissions'])
            ->each(function (object $role): void {
                $permissions = json_decode($role->permissions, true) ?: [];
                if (! in_array('announcements.manage', $permissions, true)) {
                    $permissions[] = 'announcements.manage';
                }

                DB::table('user_roles')
                    ->where('id_role', $role->id_role)
                    ->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
            });
    }

    public function down(): void
    {
        DB::table('user_roles')
            ->where('is_builtin', true)
            ->whereIn('slug', ['super_admin', 'hrd', 'direktur'])
            ->get(['id_role', 'permissions'])
            ->each(function (object $role): void {
                $permissions = array_values(array_filter(
                    json_decode($role->permissions, true) ?: [],
                    fn (string $permission): bool => $permission !== 'announcements.manage',
                ));

                DB::table('user_roles')
                    ->where('id_role', $role->id_role)
                    ->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
            });
    }
};

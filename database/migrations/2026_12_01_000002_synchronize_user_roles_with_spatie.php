<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $roleNames = DB::table('users')->whereNotNull('role')->distinct()->pluck('role');

        foreach ($roleNames as $roleName) {
            $exists = DB::table('roles')->where('name', $roleName)->where('guard_name', 'web')->exists();
            if (!$exists) {
                DB::table('roles')->insert([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $roleIds = DB::table('roles')->where('guard_name', 'web')->pluck('id', 'name');
        $modelType = App\Models\User::class;

        DB::table('model_has_roles')->where('model_type', $modelType)->delete();

        DB::table('users')
            ->whereNotNull('role')
            ->orderBy('id')
            ->chunkById(500, function ($users) use ($roleIds, $modelType) {
                $rows = [];
                foreach ($users as $user) {
                    if (isset($roleIds[$user->role])) {
                        $rows[] = [
                            'role_id' => $roleIds[$user->role],
                            'model_type' => $modelType,
                            'model_id' => $user->id,
                        ];
                    }
                }

                if ($rows) {
                    DB::table('model_has_roles')->insert($rows);
                }
            });
    }

    public function down(): void
    {
        // users.role remains the compatibility source of truth; synchronization is not destructive.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Users now have to verify their email address (User implements MustVerifyEmail) and the staff area
 * requires a verified email. Accounts that already hold a staff role were created and vetted before
 * this change, so mark them verified rather than locking existing staff out.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $roles = $tables['roles'] ?? 'roles';
        $pivot = $tables['model_has_roles'] ?? 'model_has_roles';

        $staffIds = DB::table($pivot)
            ->join($roles, "{$roles}.id", '=', "{$pivot}.role_id")
            ->whereIn("{$roles}.name", ['master', 'engineer'])
            ->where("{$pivot}.model_type", \App\Models\User::class)
            ->pluck("{$pivot}.model_id");

        DB::table('users')
            ->whereIn('id', $staffIds)
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Intentionally empty: we cannot tell which accounts were unverified before.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a login username (Staff Hub accounts log in by username).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
        });

        // Backfill existing accounts from the local part of their email.
        foreach (DB::table('users')->whereNull('username')->get(['id', 'email']) as $user) {
            $base = strtolower(preg_replace('/[^A-Za-z0-9_-]/', '', explode('@', (string) $user->email)[0]) ?: 'user'.$user->id);
            $username = $base;

            while (DB::table('users')->where('username', $username)->exists()) {
                $username = $base.'-'.$user->id;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};

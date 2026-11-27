<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('username', 50)->nullable()->unique();
        });

        DB::table('users')->where('role', '!=', 'admin')->eachById(function ($user) {
            $base = Str::substr(Str::slug(Str::before($user->email, '@')), 0, 30);
            if (strlen($base) < 3) {
                $base = 'funcionario-'.$user->id;
            }
            $username = $base;

            for ($suffix = 1; DB::table('users')->where('username', $username)->exists(); $suffix++) {
                $username = $base.'-'.$suffix;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    public function down(): void
    {
        // Preserve accounts without an e-mail when reverting to the original schema.
        DB::table('users')->whereNull('email')->eachById(function ($user) {
            do {
                $email = Str::uuid().'@local.invalid';
            } while (DB::table('users')->where('email', $email)->exists());

            DB::table('users')->where('id', $user->id)->update(['email' => $email]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
            $table->string('email')->nullable(false)->change();
        });
    }
};

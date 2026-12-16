<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Check if admin already exists to prevent duplicate entry errors
        $email = getenv('CONSULTEASE_ADMIN_EMAIL');
        $password = getenv('CONSULTEASE_ADMIN_PASSWORD');
        if (!$email && !$password) {
            $this->command->info('No bootstrap administrator requested.');
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255
            || !is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new \InvalidArgumentException('Provide a valid admin email and a password of 12 to 72 bytes.');
        }

        DB::transaction(function () use ($email, $password) {
            if (DB::table('webuser')->where('email', $email)->exists()
                || DB::table('admin')->where('aemail', $email)->exists()) {
                $this->command->info('Account already exists. No changes made.');
                return;
            }

            DB::table('webuser')->insert(['email' => $email, 'usertype' => 'a']);
            DB::table('admin')->insert(['aemail' => $email, 'apassword' => Hash::make($password)]);
            $this->command->info('Administrator created.');
        });
    }
}

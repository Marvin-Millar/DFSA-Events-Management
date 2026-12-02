<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureUploadsFolder();

        $email = env('ADMIN_EMAIL', 'admin@drinksfederationsa.co.za');
        $password = env('ADMIN_PASSWORD', 'password');

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'DFSA Administrator',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $this->call(EventSeeder::class);

        $this->command->newLine();
        $this->command->info('Admin panel: /admin');
        $this->command->info("Email:    {$email}");
        $this->command->info("Password: {$password}");
        $this->command->newLine();
    }

    /**
     * Uploads live in public/uploads (see config/filesystems.php) so nothing
     * depends on a `storage:link` symlink existing on the server.
     */
    protected function ensureUploadsFolder(): void
    {
        $disk = Storage::disk('public');

        $disk->makeDirectory('banners');

        $demo = public_path('images/event-banner.jpg');

        if (File::exists($demo) && ! $disk->exists('banners/illicit-alcohol-training.jpg')) {
            $disk->put('banners/illicit-alcohol-training.jpg', File::get($demo));
        }
    }
}

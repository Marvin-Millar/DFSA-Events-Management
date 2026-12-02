<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminUser extends Command
{
    protected $signature = 'dfsa:admin
                            {--name= : Full name}
                            {--email= : Email address}
                            {--password= : Password}';

    protected $description = 'Create (or update) an administrator for the DFSA events admin panel';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Name', required: true);
        $email = $this->option('email') ?: text('Email address', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.');
        $plain = $this->option('password') ?: password('Password', required: true);

        $user = User::query()->updateOrCreate(
            ['email' => strtolower($email)],
            ['name' => $name, 'password' => Hash::make($plain), 'email_verified_at' => now()],
        );

        $this->info("Administrator {$user->email} is ready. Sign in at ".url('/admin').'.');

        return self::SUCCESS;
    }
}

<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
class CreateCmsAdmin extends Command {
    protected $signature = 'cms:create-admin';
    protected $description = 'Create a new CMS administrator interactively; never overwrite an account.';
    public function handle(): int {
        $email = trim((string) $this->ask('Administrator email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Invalid email or account already exists.'); return self::FAILURE;
        }
        $password = (string) $this->secret('New password (at least 16 characters)');
        if (strlen($password) < 16 || $password !== (string) $this->secret('Confirm password')) {
            $this->error('Password too short or confirmation differs.'); return self::FAILURE;
        }
        $user = new User(); $user->name = 'Administrator'; $user->email = $email;
        $user->password = Hash::make($password); $user->role_id = 1; $user->is_active = true; $user->save();
        $this->info('Administrator created.'); return self::SUCCESS;
    }
}

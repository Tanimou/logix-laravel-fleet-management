<?php

namespace App\Console\Commands;

use App\Models\AdminUsers;
use Filament\Commands\MakeUserCommand;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[AsCommand(name: 'make:filament-admin')]
class MakeFilamentAdminCommand extends MakeUserCommand
{
    protected $description = 'Create a new Filament admin user';

    protected $signature = 'make:filament-admin
                            {--name= : The full name of the admin user}
                            {--email= : A valid and unique email address}
                            {--password= : The password for the admin user (min. 8 characters)}';

    /**
     * @var array{'name': string | null, 'email': string | null, 'password': string | null}
     */
    protected array $options;

    /**
     * @return array{'id': string, 'full_name': string, 'email': string, 'password_hash': string, 'is_super_admin': boolean}
     */
    protected function getUserData(): array
    {
        return [
            'id' => (string) Str::uuid(), // Generate a string ID
            'full_name' => $this->options['name'] ?? text(
                label: 'Full name',
                required: true,
            ),
            'email' => $this->options['email'] ?? text(
                label: 'Email address',
                required: true,
                validate: fn (string $email): ?string => match (true) {
                    ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'The email address must be valid.',
                    AdminUsers::where('email', $email)->exists() => 'An admin user with this email address already exists',
                    default => null,
                },
            ),
            'password_hash' => Hash::make($this->options['password'] ?? password(
                label: 'Password',
                required: true,
                hint: 'Minimum 8 characters',
                validate: fn (string $password): ?string => match (true) {
                    strlen($password) < 8 => 'The password must be at least 8 characters.',
                    default => null,
                },
            )),
            'is_super_admin' => true,
            'username' => $this->options['email'] ?? text(
                label: 'Username',
                required: true,
                validate: fn (string
                $username): ?string => match (true) {
                    AdminUsers::where('username', $username)->exists() => 'An admin user with this username already exists',
                    default => null,
                },
            ),
        ];
    }

    protected function createUser(): Authenticatable
    {
        $userData = $this->getUserData();
        
        /** @var AdminUsers */
        return AdminUsers::create($userData);
    }

    protected function sendSuccessMessage(Authenticatable $user): void
    {
        $loginUrl = Filament::getLoginUrl();

        /** @var AdminUsers $user */
        $this->components->info(
            'Success! ' . ($user->email ?? 'You') . 
            " may now log in at {$loginUrl}"
        );

        if ($user instanceof AdminUsers && $user->is_super_admin) {
            $this->components->info('This user has been created with super admin privileges.');
        }
    }

    protected function getUserModel(): string
    {
        return AdminUsers::class;
    }

    public function handle(): int
    {
        $this->options = $this->options();

        if (! Filament::getCurrentPanel()) {
            $this->error('Filament has not been installed yet: php artisan filament:install --panels');

            return static::INVALID;
        }

        $user = $this->createUser();
        $this->sendSuccessMessage($user);

        return static::SUCCESS;
    }
}

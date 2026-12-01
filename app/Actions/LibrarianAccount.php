<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LibrarianAccount
{
    public const DEFAULT_EMAIL = 'root@example.it';

    public function initialize(): User
    {
        $credentials = $this->credentials();

        return User::query()->firstOrCreate(
            ['email' => $credentials['email']],
            $credentials,
        );
    }

    public function reset(bool $hard): ?User
    {
        $credentials = $this->credentials();

        return DB::transaction(function () use ($credentials, $hard): ?User {
            $user = User::query()
                ->where('email', $credentials['email'])
                ->lockForUpdate()
                ->first();

            if ($user === null && $credentials['email'] !== self::DEFAULT_EMAIL) {
                $user = User::query()
                    ->where('email', self::DEFAULT_EMAIL)
                    ->lockForUpdate()
                    ->first();
            }

            if ($hard) {
                $user?->delete();

                return $this->initialize();
            }

            $user?->update($credentials);

            return $user;
        });
    }

    /**
     * @return array{name: string, email: string, password: string}
     */
    private function credentials(): array
    {
        return [
            'name' => Config::string('biblio.librarian.name'),
            'email' => Str::lower(trim(Config::string('biblio.librarian.email'))),
            'password' => Config::string('biblio.librarian.password'),
        ];
    }
}

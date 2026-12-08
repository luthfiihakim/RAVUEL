<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetDemoPasswords extends Command
{
    protected $signature = 'ravuel:demo-passwords {password : New password for the demo accounts (at least 12 characters)} {--domain=cargotrace.test : Email domain that identifies the demo accounts}';

    protected $description = 'Replace the seeded demo password on every demo account before the app is exposed publicly';

    public function handle(): int
    {
        $password = (string) $this->argument('password');

        if (mb_strlen($password) < 12) {
            $this->error('The password must be at least 12 characters long.');

            return self::FAILURE;
        }

        $domain = ltrim((string) $this->option('domain'), '@');
        $hash = Hash::make($password);
        $count = 0;

        User::query()
            ->where('email', 'like', '%@'.$domain)
            ->each(function (User $user) use ($hash, &$count) {
                $user->forceFill(['password' => $hash])->save();
                $count++;
            });

        $this->info("Updated {$count} account(s) ending with @{$domain}.");

        return self::SUCCESS;
    }
}

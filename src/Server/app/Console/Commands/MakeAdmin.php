<?php

namespace App\Console\Commands;

use App\Enums\ItemStatus;
use App\Models\User;
use App\Site\Catalog;
use App\Site\ContentType;
use App\Site\Editor;
use Illuminate\Console\Command;

/** Makes a member a site admin, creating the account (and its profile) if it does not exist yet. */
class MakeAdmin extends Command
{
    protected $signature = 'pinoy:admin {email} {--name=} {--username=} {--password=}';

    protected $description = 'Make a Pinoy Central site admin (creates the account if needed)';

    public function handle(Editor $editor, Catalog $catalog): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $password = $this->option('password') ?: $this->secret('Password for the new account');
            if (! is_string($password) || strlen($password) < 8) {
                $this->error('Give a password of at least 8 characters.');

                return self::FAILURE;
            }
            $user = User::create(['name' => $this->option('name') ?: $email, 'email' => $email, 'password' => $password]);
            $this->info("Created {$email}.");
        }

        $user->forceFill(['is_admin' => true])->save();

        if ($catalog->profileOf($user->id) === null) {
            $username = $this->option('username') ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', explode('@', $email)[0]));
            $editor->create(ContentType::PROFILE, [
                'title' => $user->name,
                'slug' => $editor->freeSlug(ContentType::PROFILE, trim($username, '-'), $user->name, null),
                'status' => ItemStatus::Published,
            ], $user);
        }

        $this->info("{$email} is a site admin.");

        return self::SUCCESS;
    }
}

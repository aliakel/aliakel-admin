<?php

namespace AliAkel\Admin\Console;

use AliAkel\Admin\Auth\TwoFactor;
use Illuminate\Console\Command;

class ResetTwoFactorCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:reset-two-factor {username}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove two-factor authentication from an admin user who lost their device';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userModel = config('admin.database.users_model');

        $user = $userModel::query()->where('username', $this->argument('username'))->first();

        if (is_null($user)) {
            $this->error('The user you entered does not exist');

            return 1;
        }

        TwoFactor::disable($user);

        $this->info('Two-factor authentication was reset.');

        return 0;
    }
}

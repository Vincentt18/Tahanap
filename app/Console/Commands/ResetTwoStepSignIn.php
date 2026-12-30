<?php

namespace App\Console\Commands;

use App\Models\AdminAction;
use App\Models\User;
use App\Services\TwoStepSignIn;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('admin:reset-two-step {email : Email address of the admin account}')]
#[Description('Let an admin who lost their phone and recovery codes set up two-step sign-in again')]
class ResetTwoStepSignIn extends Command
{
    public function handle(TwoStepSignIn $twoStepSignIn): int
    {
        $admin = User::query()->where('role', 'admin')->where('email', $this->argument('email'))->first();

        if ($admin === null) {
            $this->error('No admin account uses that email address.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($twoStepSignIn, $admin): void {
            $twoStepSignIn->reset($admin);
            AdminAction::record(null, 'two_step_reset', $admin->historyName());
        });
        $this->info("{$admin->email} will set up two-step sign-in again at the next sign-in.");

        return self::SUCCESS;
    }
}

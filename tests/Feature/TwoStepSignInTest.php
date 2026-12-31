<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\User;
use App\Services\TwoStepSignIn;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TwoStepSignInTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([59, '287082'])]
    #[TestWith([1111111109, '081804'])]
    #[TestWith([1234567890, '005924'])]
    #[TestWith([20000000000, '353130'])]
    public function test_codes_match_the_published_examples(int $time, string $code): void
    {
        $this->assertSame($code, app(TwoStepSignIn::class)->codeAt(UserFactory::TWO_STEP_SECRET, intdiv($time, 30)));
    }

    public function test_admin_sets_up_two_step_sign_in_before_opening_any_page(): void
    {
        $admin = User::factory()->withoutTwoStepSignIn()->create(['role' => 'admin']);
        $this->signIn($admin);

        foreach (['dashboard', 'admin.users.index', 'home', 'profile.edit'] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('two-step.setup'));
        }
        $this->get(route('two-step.challenge'))->assertRedirect(route('two-step.setup'));

        $secret = $this->get(route('two-step.setup'))->assertOk()->viewData('secret');
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
        $this->assertSame($secret, $this->get(route('two-step.setup'))->viewData('secret'));
        $this->post(route('two-step.enable'), ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $this->assertFalse($admin->fresh()->hasTwoStepSignIn());

        $this->post(route('two-step.enable'), ['code' => $this->code($secret)])->assertRedirect(route('two-step.recovery-codes'));
        $this->assertCount(8, $this->get(route('two-step.recovery-codes'))->assertOk()->viewData('recoveryCodes'));
        $this->get(route('two-step.recovery-codes'))->assertRedirect(route('dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertStringNotContainsString($secret, (string) DB::table('users')->where('id', $admin->id)->value('two_factor_secret'));
    }

    public function test_admin_enters_a_code_after_the_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->signIn($admin);

        $this->get(route('admin.users.index'))->assertRedirect(route('two-step.challenge'));
        $this->put(route('password.update'), ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect(route('two-step.challenge'));
        $this->getJson(route('admin.users.index'))->assertForbidden();
        $this->get(route('two-step.setup'))->assertRedirect(route('two-step.challenge'));
        $this->post(route('two-step.enable'), ['code' => '123456'])->assertRedirect(route('two-step.challenge'));
        $this->post(route('two-step.recovery-codes.replace'), ['current_password' => 'password'])->assertRedirect(route('two-step.challenge'));

        $this->get(route('admin.users.index'));
        $this->post(route('two-step.verify'), ['code' => $this->code()])->assertRedirect(route('admin.users.index'));
        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_a_code_works_once_and_old_codes_are_refused(): void
    {
        $this->freezeTime();
        $service = app(TwoStepSignIn::class);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->assertFalse($service->accepts($admin, $service->codeAt(UserFactory::TWO_STEP_SECRET, $service->currentStep() - 2)));
        $this->assertTrue($service->accepts($admin, $this->code()));
        $this->assertFalse($service->accepts($admin, $this->code()));
        $this->assertFalse($service->accepts($admin, $service->codeAt(UserFactory::TWO_STEP_SECRET, $service->currentStep() - 1)));
    }

    public function test_recovery_code_works_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $recoveryCode = app(TwoStepSignIn::class)->replaceRecoveryCodes($admin)[0];

        $this->signIn($admin);
        $this->post(route('two-step.verify'), ['code' => strtoupper($recoveryCode)])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
        $this->get(route('profile.edit'))->assertOk()->assertSee('You have 7 recovery codes left.');

        $this->post(route('logout'));
        $this->signIn($admin);
        $this->post(route('two-step.verify'), ['code' => $recoveryCode])->assertSessionHasErrors('code');
    }

    public function test_wrong_codes_block_the_form_for_a_while(): void
    {
        $this->signIn(User::factory()->create(['role' => 'admin']));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('two-step.verify'), ['code' => 'wrong'])->assertSessionHasErrors('code');
        }
        $this->post(route('two-step.verify'), ['code' => $this->code()])->assertSessionHasErrors('code');

        $this->travel(6)->minutes();
        $this->post(route('two-step.verify'), ['code' => $this->code()])->assertSessionHasNoErrors();
    }

    public function test_new_phone_needs_the_password_and_ends_other_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'created_at' => now()->subDay()]);
        $service = app(TwoStepSignIn::class);
        $this->actingAs($admin);
        $oldMark = session('two_step_passed');
        $this->travel(5)->minutes();

        $secret = $this->get(route('two-step.setup'))->assertOk()->viewData('secret');
        $this->post(route('two-step.enable'), ['code' => $this->code($secret), 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post(route('two-step.enable'), ['code' => $this->code($secret), 'current_password' => 'password'])->assertSessionHasNoErrors();

        $this->assertSame($secret, $admin->fresh()->two_factor_secret);
        $this->assertTrue($service->hasPassed(session()->driver(), $admin->fresh()));
        $this->withSession(['two_step_passed' => $oldMark])->get(route('admin.dashboard'))->assertRedirect(route('two-step.challenge'));
    }

    public function test_admin_turns_two_step_sign_in_off_with_the_password_and_on_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('profile.edit'))->assertSee('Turn off two-step sign-in');

        $this->delete(route('two-step.turn-off'), ['current_password' => 'wrong'])->assertSessionHasErrorsIn('twoStepOff', 'current_password');
        $this->assertTrue($admin->fresh()->hasTwoStepSignIn());
        $this->delete(route('two-step.turn-off'), ['current_password' => 'password'])->assertRedirect(route('profile.edit'));
        $this->assertNull($admin->fresh()->two_factor_secret);

        $this->post(route('logout'));
        $this->signIn($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('profile.edit'))->assertSee('Anyone who learns your password')->assertDontSee('Turn off two-step sign-in');

        $secret = $this->get(route('two-step.setup'))->assertOk()->assertDontSee('Not now')->viewData('secret');
        $this->post(route('two-step.enable'), ['code' => $this->code($secret)])->assertRedirect(route('two-step.recovery-codes'));
        $this->assertTrue($admin->fresh()->hasTwoStepSignIn());
        $this->assertSame(['two_step_turned_off', 'two_step_turned_on'], AdminAction::query()->oldest('id')->pluck('action')->all());

        $this->post(route('logout'));
        $this->signIn($admin);
        $this->get(route('admin.dashboard'))->assertRedirect(route('two-step.challenge'));
    }

    public function test_new_admin_can_choose_not_now(): void
    {
        $admin = User::factory()->withoutTwoStepSignIn()->create(['role' => 'admin']);
        $this->signIn($admin);
        $this->get(route('admin.users.index'))->assertRedirect(route('two-step.setup'));
        $this->get(route('two-step.setup'))->assertSee('Not now');

        $this->delete(route('two-step.turn-off'))->assertRedirect(route('admin.users.index'));
        $this->app['auth']->forgetGuards();

        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_two_step_sign_in_cannot_be_turned_off_before_entering_the_code_or_by_other_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->signIn($admin);

        $this->delete(route('two-step.turn-off'), ['current_password' => 'password'])->assertRedirect(route('two-step.challenge'));

        $this->assertTrue($admin->fresh()->hasTwoStepSignIn());
        $this->actingAs(User::factory()->create(['role' => 'landlord']))->delete(route('two-step.turn-off'))->assertNotFound();
    }

    public function test_making_new_recovery_codes_needs_the_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('two-step.recovery-codes.replace'), ['current_password' => 'wrong'])->assertSessionHasErrorsIn('twoStep', 'current_password');
        $this->assertNull($admin->fresh()->two_factor_recovery_codes);
        $this->post(route('two-step.recovery-codes.replace'), ['current_password' => 'password'])->assertRedirect(route('two-step.recovery-codes'));
        $this->assertCount(8, $admin->fresh()->two_factor_recovery_codes);
    }

    public function test_other_roles_are_not_asked_for_a_code(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'landlord']))->get(route('landlord.dashboard'))->assertOk();
        $this->get(route('two-step.setup'))->assertNotFound();
        $this->get(route('profile.edit'))->assertOk()->assertDontSee('Two-step sign-in');
    }

    public function test_server_command_lets_a_locked_out_admin_start_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        DB::table('users')->where('id', $admin->id)->update(['two_factor_secret' => 'saved with another APP_KEY']);

        $this->artisan('admin:reset-two-step', ['email' => User::factory()->create()->email])->assertFailed();
        $this->artisan('admin:reset-two-step', ['email' => $admin->email])->assertSuccessful();

        $this->assertFalse($admin->fresh()->hasTwoStepSignIn());
        $this->assertFalse($admin->fresh()->hasTurnedOffTwoStepSignIn(), 'The admin must be asked again.');
        $this->assertSame('two_step_reset', AdminAction::query()->sole()->action);
    }

    private function signIn(User $user): void
    {
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    private function code(string $secret = UserFactory::TWO_STEP_SECRET): string
    {
        $service = app(TwoStepSignIn::class);

        return $service->codeAt($secret, $service->currentStep());
    }
}

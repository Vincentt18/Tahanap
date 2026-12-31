<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EmailHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class EmailHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_see_a_warning_after_a_queued_email_fails_until_an_email_is_sent(): void
    {
        config(['queue.default' => 'database', 'app.error_alert_email' => 'owner@example.com']);
        $workingMailer = config('mail.default');
        $this->breakMailServer('Failed to authenticate on SMTP server with username "owner@gmail.com".');
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->unverified()->create()->sendEmailVerificationNotification();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertDontSee('Emails are not being sent');

        $this->artisan('queue:work', ['--once' => true]);

        $this->get(route('admin.dashboard'))
            ->assertSee('Emails are not being sent')
            ->assertSee('create a new app password')
            ->assertDontSee('owner@gmail.com');
        $this->from(route('admin.dashboard'))->followingRedirects()->post(route('admin.email-check'))
            ->assertSee('Emails are not being sent')
            ->assertSee('The test email could not be sent.');

        config(['mail.default' => $workingMailer]);
        $this->followingRedirects()->post(route('admin.email-check'))
            ->assertSee('Test email sent.')
            ->assertDontSee('Emails are not being sent');
    }

    #[TestWith(['Expected response code "250" but got code "550", with message "550-5.4.5 Daily user sending limit exceeded."', 'sending limit'])]
    #[TestWith(['Connection could not be established with host "smtp.gmail.com:587"', 'could not be reached'])]
    #[TestWith(['Expected response code "250" but got code "553", with message "553-5.1.3 The recipient address is not valid."', null])]
    public function test_the_warning_explains_the_kind_of_problem(string $error, ?string $warning): void
    {
        report(new TransportException($error));

        $shown = app(EmailHealth::class)->warning();
        $warning === null ? $this->assertNull($shown) : $this->assertStringContainsString($warning, (string) $shown);
    }

    public function test_other_errors_do_not_warn_about_email(): void
    {
        report(new RuntimeException('Connection refused'));

        $this->assertNull(app(EmailHealth::class)->warning());
    }

    public function test_a_live_site_with_emails_turned_off_tells_the_admin(): void
    {
        config(['mail.default' => 'log']);
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertSee('Emails are turned off')
            ->assertDontSee('Send me a test email');
    }

    public function test_only_admins_can_send_the_test_email(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'landlord']))
            ->post(route('admin.email-check'))
            ->assertForbidden();
    }

    private function breakMailServer(string $error): void
    {
        Mail::extend('broken', fn (): AbstractTransport => new class($error) extends AbstractTransport
        {
            public function __construct(private string $error)
            {
                parent::__construct();
            }

            protected function doSend(SentMessage $message): void
            {
                throw new TransportException($this->error);
            }

            public function __toString(): string
            {
                return 'broken';
            }
        });
        config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
    }
}

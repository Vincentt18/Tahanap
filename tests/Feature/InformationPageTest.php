<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InformationPageTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['terms', 'Terms of Use'])]
    #[TestWith(['privacy', 'Privacy Notice'])]
    #[TestWith(['contact', 'Contact us'])]
    public function test_public_pages_open_for_everyone_and_are_linked(string $routeName, string $heading): void
    {
        $this->get(route($routeName))->assertOk()->assertSee($heading)->assertDontSee('noindex');
        $this->get(route('home'))->assertSee('href="'.route($routeName).'"', false);
        $this->get('/sitemap.xml')->assertSee(route($routeName));
        $this->actingAs(User::factory()->create(['role' => 'tenant']))->get(route($routeName))->assertOk();
    }

    public function test_contact_page_shows_only_the_details_that_are_set(): void
    {
        config(['contact' => ['email' => 'help@example.com', 'phone' => '+63 (917) 123-4567', 'hours' => null]]);

        $this->get(route('contact'))
            ->assertSee('href="mailto:help@example.com"', false)
            ->assertSee('href="tel:+639171234567"', false)
            ->assertDontSee('When we answer')
            ->assertDontSee('not available yet');

        config(['contact' => ['email' => null, 'phone' => '', 'hours' => null]]);
        $this->get(route('contact'))->assertSee('not available yet')->assertDontSee('mailto:');
    }

    public function test_sign_up_links_to_the_terms_and_privacy_notice(): void
    {
        $this->get(route('register'))
            ->assertSee('href="'.route('terms').'"', false)
            ->assertSee('href="'.route('privacy').'"', false);
    }

    public function test_suspension_email_links_to_the_contact_page(): void
    {
        $mail = (new AccountStatusChanged(isSuspended: true, reason: 'Fake listing'))->toMail(User::factory()->make());

        $this->assertSame(route('contact'), $mail->actionUrl);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountMailWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_password_reset_sends_mail_and_the_link_resets_the_password(): void
    {
        if (getenv('MOMNEST_TEST_SMTP') === '1') {
            config([
                'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1',
                'mail.mailers.smtp.port' => 1026, 'mail.mailers.smtp.scheme' => 'smtp',
                'mail.mailers.smtp.username' => null, 'mail.mailers.smtp.password' => null,
                'mail.mailers.smtp.url' => null, 'mail.mailers.smtp.timeout' => 5,
            ]);
        }

        $messages = [];
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$messages) {
            $messages[] = $event->sent->getOriginalMessage();
        });

        $email = 'mail-'.Str::uuid().'@momnest.test';
        $credentials = ['email' => $email, 'password' => 'Temporary-Password-26'];
        $this->post(route('register'), $credentials + [
            'name' => 'Kiểm thử SMTP', 'terms' => 1, 'password_confirmation' => $credentials['password'],
        ])->assertRedirect(route('mother.profile'));
        $this->assertCount(0, $messages);

        $this->post(route('logout'))->assertRedirect();
        $this->post(route('password.email'), ['email' => $email])->assertRedirect();
        $this->assertCount(1, $messages);
        $this->assertEquals($email, $messages[0]->getTo()[0]->getAddress());
        $resetUrl = $this->link($messages[0]->getHtmlBody(), 'dat-lai-mat-khau');
        $this->get($resetUrl)->assertOk();
        $token = basename(parse_url($resetUrl, PHP_URL_PATH));
        $this->post(route('password.update'), [
            'email' => $email, 'token' => $token, 'password' => 'A-Different-Password-26',
            'password_confirmation' => 'A-Different-Password-26',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('A-Different-Password-26', User::where('email', $email)->firstOrFail()->password));
    }

    private function link(string $body, string $path): string
    {
        preg_match('~href="([^"]+/'.$path.'/[^"]+)"~', $body, $matches);
        $this->assertArrayHasKey(1, $matches);

        return html_entity_decode($matches[1], ENT_QUOTES);
    }
}

<?php

namespace Tests\Commands;

use App\Mail\AccessLinkEmail;
use App\Mail\Message;
use App\Mail\Notice;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email as SymfonyEmail;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class EmailTest extends TestCase
{
    public function test_a_command_sends_a_sample_through_the_queue(): void
    {
        $this->artisan('mail:sample', ['address' => 'maintainer@example.com'])->assertSuccessful();

        $this->assertSame([], $this->sent());

        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        [$email] = $this->sent();
        $this->assertSame('maintainer@example.com', $email->getTo()[0]->getAddress());

        foreach ([$email->getHtmlBody(), $email->getTextBody()] as $body) {
            $this->assertStringContainsString('Este é um e-mail de teste', $body);
            $this->assertStringContainsString('Abrir o site', $body);
            $this->assertStringContainsString('Este é um e-mail automático. Não responda.', $body);
        }

        $this->assertStringContainsString('/static/images/logo_preta_png.png', $email->getHtmlBody());
        $this->assertStringContainsString('/static/images/integrandoIcon.png', $email->getHtmlBody());
    }

    public function test_a_failed_email_is_tried_again_with_longer_pauses_and_then_stays_in_a_list(): void
    {
        $this->freezeSecond();
        $this->breakTheMailServer();
        $this->artisan('mail:sample', ['address' => 'maintainer@example.com']);

        $pauses = [];

        while ($job = DB::table('jobs')->first()) {
            $pauses[] = $job->available_at - now()->timestamp;
            $this->travelTo(now()->setTimestamp($job->available_at));
            $this->artisan('queue:work', ['--once' => true]);
        }

        $this->assertSame([0, 60, 300, 1800, 7200], $pauses);
        $this->assertSame(1, DB::table('failed_jobs')->count());
    }

    public function test_only_an_email_without_an_access_link_sends_a_hidden_copy(): void
    {
        config(['integrando.mail_copy_to' => 'project@example.com']);

        Mail::to('someone@gmail.com')->sendNow($this->notice());
        Mail::to('someone@gmail.com')->sendNow($this->accessLink());

        [$notice, $accessLink] = $this->sent();
        $this->assertSame('project@example.com', $notice->getBcc()[0]->getAddress());
        $this->assertSame([], $accessLink->getBcc());
    }

    public function test_the_queue_hides_an_access_link(): void
    {
        Mail::to('someone@gmail.com')->queue($this->accessLink());

        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertStringNotContainsString('secret-link', DB::table('jobs')->value('payload'));
    }

    public function test_staging_sends_every_message_to_one_test_address(): void
    {
        config(['integrando.mail_copy_to' => 'project@example.com', 'integrando.staging_mailbox' => 'staging@example.com']);
        $this->app['env'] = 'staging';
        $this->app->getProvider(AppServiceProvider::class)->boot();

        Mail::to('someone@gmail.com')->cc('other@gmail.com')->sendNow($this->notice());

        [$email] = $this->sent();
        $this->assertSame(['staging@example.com'], array_map(fn ($address) => $address->getAddress(), $email->getTo()));
        $this->assertSame([[], []], [$email->getCc(), $email->getBcc()]);
    }

    public function test_text_that_a_person_typed_cannot_add_html(): void
    {
        Mail::to('someone@gmail.com')->sendNow($this->notice('<b>Ana</b> <script>alert(1)</script>'));

        [$email] = $this->sent();
        $this->assertStringNotContainsString('<b>Ana', $email->getHtmlBody());
        $this->assertStringNotContainsString('<script>', $email->getHtmlBody());
        $this->assertStringContainsString('&lt;b&gt;Ana&lt;/b&gt;', $email->getHtmlBody());
        $this->assertStringContainsString('<b>Ana</b>', $email->getTextBody());
    }

    /** @return list<SymfonyEmail> */
    private function sent(): array
    {
        return Mail::mailer()->getSymfonyTransport()->messages()
            ->map(fn (SentMessage $message) => $message->getOriginalMessage())->all();
    }

    private function notice(string $text = 'A text'): Notice
    {
        return new class($text) extends Notice
        {
            public function __construct(private string $text) {}

            protected function message(): Message
            {
                return new Message($this->text, $this->text, [$this->text], [$this->text => $this->text]);
            }
        };
    }

    private function accessLink(): AccessLinkEmail
    {
        return new TestAccessLink('https://integrando.test/secret-link');
    }

    private function breakTheMailServer(): void
    {
        Mail::extend('broken', fn () => new class implements TransportInterface
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new RuntimeException('The mail server does not answer.');
            }

            public function __toString(): string
            {
                return 'broken';
            }
        });
        config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'broken']]);
    }
}

class TestAccessLink extends AccessLinkEmail
{
    protected function message(): Message
    {
        return new Message('Link', 'Link', [], button: ['Abrir', $this->link]);
    }
}

<?php

namespace Tests\Feature\Guest;

use App\Http\Middleware\SetLocale\SetLocale;
use App\Http\Middleware\TrackVisitor;
use App\Livewire\Customer\ContactForm;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;
use Tests\TestCase;

class ContactAndInfraTest extends TestCase
{
    use RefreshDatabase;

    private function fill($component)
    {
        return $component->set('name', 'Budi')
            ->set('email', 'budi@example.com')
            ->set('subject', 'Pesanan')
            ->set('message', 'Halo, saya mau tanya.');
    }

    public function test_contact_form_is_rate_limited_to_three_per_ten_minutes(): void
    {
        RateLimiter::clear('contact-form:127.0.0.1');

        for ($i = 0; $i < 3; $i++) {
            $this->fill(Livewire::test(ContactForm::class))->call('submit')->assertHasNoErrors();
        }

        $this->fill(Livewire::test(ContactForm::class))
            ->call('submit')
            ->assertHasErrors(['message'])
            ->assertSee('Terlalu banyak pesan. Coba lagi nanti.');

        $this->assertDatabaseCount('contact_messages', 3);
    }

    public function test_honeypot_pretends_success_without_saving(): void
    {
        $this->fill(Livewire::test(ContactForm::class))
            ->set('website', 'http://spam.example')
            ->call('submit')
            ->assertSet('sent', true);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_set_locale_is_persistent_livewire_middleware(): void
    {
        $persistent = app(PersistentMiddleware::class)->getPersistentMiddleware();
        $this->assertContains(SetLocale::class, $persistent);
    }

    public function test_track_visitor_increments_counters(): void
    {
        Cache::flush();
        $mw = new TrackVisitor();

        foreach (range(1, 2) as $_) {
            session()->flush();
            $mw->handle(Request::create('/'), fn () => response('ok'));
        }

        $this->assertSame(2, (int) Cache::get('visitors_today'));
        $this->assertSame(2, (int) Cache::get('visitors_total'));
    }

    public function test_contact_page_only_renders_google_maps_iframe(): void
    {
        Setting::create(['key' => 'contact_maps_embed', 'type' => 'text', 'group' => 'contact', 'label' => 'Maps', 'value' => '<iframe src="https://www.google.com/maps/embed?pb=abc" width="600"></iframe><script>alert(1)</script>']);
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('src="https://www.google.com/maps/embed?pb=abc"', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_contact_page_ignores_non_google_iframe(): void
    {
        Setting::create(['key' => 'contact_maps_embed', 'type' => 'text', 'group' => 'contact', 'label' => 'Maps', 'value' => '<iframe src="https://evil.example/x"></iframe>']);
        $this->get(route('contact'))
            ->assertOk()
            ->assertDontSee('evil.example', false);
    }

    public function test_validation_messages_are_indonesian_for_id_locale(): void
    {
        app()->setLocale('id');

        Livewire::test(ContactForm::class)
            ->call('submit')
            ->assertSee('wajib diisi');
    }
}

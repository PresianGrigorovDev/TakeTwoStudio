<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalculatorLeadTest extends TestCase
{
    use RefreshDatabase;

    public static function services(): array
    {
        return [['Prom', '/proms'], ['Wedding', '/weddings']];
    }

    #[DataProvider('services')]
    public function test_only_a_successful_submission_renders_the_consent_gated_event_once(string $type, string $page): void
    {
        $this->seed();
        Mail::fake();
        config(['services.google_analytics.measurement_id' => 'G-TEST']);

        $this->from($page)->post('/submit-order', ['orderType' => $type])
            ->assertSessionHasErrors()->assertSessionMissing('calculator_lead');

        $this->from($page)->post('/submit-order', [
            'name' => 'Тест',
            'phone' => '0000000000',
            'details' => 'Тестов пакет',
            'final_price' => 100,
            'orderType' => $type,
            'gdpr_consent' => '1',
        ])->assertRedirect($page)->assertSessionHas('calculator_lead', $type);

        $this->assertDatabaseHas('orders', ['name' => 'Тест', 'phone' => '0000000000']);
        $this->get($page)->assertOk()->assertSee("gtag('event', 'generate_lead'", false);
        $this->get($page)->assertOk()->assertDontSee("gtag('event', 'generate_lead'", false);
    }
}

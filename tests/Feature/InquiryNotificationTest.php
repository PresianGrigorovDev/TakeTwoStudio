<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InquiryNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_public_flows_deliver_rendered_messages_to_the_configured_admin(): void
    {
        $this->seed();
        config(['mail.default' => 'array', 'mail.admin_email' => 'studio@example.test']);
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $customer = ['name' => 'Тест Клиент', 'phone' => '0000000000', 'gdpr_consent' => '1'];

        $page = $this->get('/commercial')->assertOk();
        $document = new \DOMDocument();
        @$document->loadHTML($page->getContent());
        $forms = new \DOMXPath($document);
        $form = $forms->query('//form[.//input[@name="form" and @value="commercial-inquiry"]]')->item(0);
        $this->assertNotNull($form);
        $this->post($form->getAttribute('action'), $customer + [
            'form' => 'commercial-inquiry', 'orderType' => 'Реклама и Бизнес',
            'message' => 'Продуктови снимки', 'promo_code' => 'TEST10',
        ])->assertRedirect(url('/commercial').'#contact');
        $this->assertStringContainsString('TEST10', Inquiry::latest('id')->firstOrFail()->message);

        $this->post('/submit-order', $customer + ['orderType' => 'Wedding', 'final_price' => 100, 'details' => 'Пакет'])
            ->assertSessionHas('success');
        $this->post('/submit-booking', $customer + [
            'service_type' => 'Сватба', 'event_date' => now()->addYear()->toDateString(),
            'start_time' => '12:00', 'end_time' => '13:00',
        ])->assertSessionHas('success');

        $this->assertCount(3, $transport->messages());
        foreach ($transport->messages() as $sent) {
            $email = $sent->getOriginalMessage();
            $this->assertSame('studio@example.test', $email->getTo()[0]->getAddress());
            $this->assertStringContainsString('Тест Клиент', $email->getHtmlBody());
        }
    }
}

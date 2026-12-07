<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\PaymentItem;
use PHPUnit\Framework\TestCase;

class PaymentScholarshipReceivedAmountTest extends TestCase
{
    private function payment(float $paymentScholarship, array $items): Payment
    {
        $payment = new Payment(['scholarship_amount' => $paymentScholarship]);
        $payment->setRelation('items', collect($items)->map(fn ($item) => new PaymentItem($item)));

        return $payment;
    }

    public function test_free_studentship_alone_is_not_reported_as_scholarship(): void
    {
        // payments.scholarship_amount holds scholarship + free studentship together.
        $payment = $this->payment(1560, [
            ['amount' => 1000, 'scholarship_amount' => 0, 'free_studentship_amount' => 1560],
            ['amount' => 400, 'scholarship_amount' => 0, 'free_studentship_amount' => 0],
        ]);

        $this->assertSame(0.0, $payment->scholarship_received_amount);
        $this->assertSame(1560.0, $payment->free_studentship_received_amount);
    }

    public function test_item_scholarship_is_used_when_recorded(): void
    {
        $payment = $this->payment(800, [
            ['amount' => 1000, 'scholarship_amount' => 500, 'free_studentship_amount' => 300],
        ]);

        $this->assertSame(500.0, $payment->scholarship_received_amount);
        $this->assertSame(300.0, $payment->free_studentship_received_amount);
    }

    public function test_older_payments_without_item_breakdown_use_the_payment_total(): void
    {
        $payment = $this->payment(700, [
            ['amount' => 1000, 'scholarship_amount' => 0, 'free_studentship_amount' => 0],
        ]);

        $this->assertSame(700.0, $payment->scholarship_received_amount);
    }
}

<?php

namespace Tests\Feature\Deals;

use App\Models\Deal;
use App\Models\DealEvent;
use App\Models\Payment;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Focused on request-level idempotency (docs/spec.md), not row-locking concurrency
 * — a single process calling the endpoint multiple times in sequence is enough to
 * exercise this, unlike LockUnitConcurrencyTest's genuine multi-process race.
 */
class ConfirmPaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private Deal $deal;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $unit = Unit::create([
            'unit_id' => 'IDEM.01',
            'floor' => 1,
            'door' => '01',
            'area_m2' => 30,
            'features' => [],
            'asking_price_eur' => 100000,
            'includes_parking' => true,
            'status' => 'locked',
            'locked_until' => now()->addMinutes(10),
        ]);

        $this->deal = Deal::create([
            'unit_id' => $unit->id,
            'session_token' => 'session-idem',
            'status' => 'payment_pending',
            'terms_reviewed_at' => now(),
        ]);

        $unit->update(['current_deal_id' => $this->deal->id]);

        $this->payment = Payment::create([
            'deal_id' => $this->deal->id,
            'status' => 'pending',
            'amount_eur' => 6000,
        ]);
    }

    public function test_first_confirmation_completes_the_payment(): void
    {
        $response = $this->postJson("/api/deals/{$this->deal->id}/confirm-payment", [
            'idempotencyKey' => 'key-1',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.status', 'paid');
        $response->assertJsonPath('data.payment.status', 'succeeded');

        $this->assertSame('succeeded', $this->payment->refresh()->status);
        $this->assertSame('key-1', $this->payment->idempotency_key);
        $this->assertSame('reserved_paid', $this->deal->unit->refresh()->status);
    }

    public function test_replaying_the_same_idempotency_key_returns_the_cached_result_without_reprocessing(): void
    {
        $this->postJson("/api/deals/{$this->deal->id}/confirm-payment", ['idempotencyKey' => 'key-1'])
            ->assertOk();

        $response = $this->postJson("/api/deals/{$this->deal->id}/confirm-payment", ['idempotencyKey' => 'key-1']);

        $response->assertOk();
        $response->assertJsonPath('data.status', 'paid');
        $response->assertJsonPath('data.payment.status', 'succeeded');

        // The actual no-duplicate-side-effects assertion: replaying must not log a
        // second ConfirmPayment event or touch the payment row a second time.
        $this->assertSame(
            1,
            DealEvent::where('deal_id', $this->deal->id)->where('tool_name', 'ConfirmPayment')->count()
        );
        $this->assertSame(1, Payment::where('deal_id', $this->deal->id)->count());
    }

    public function test_a_different_idempotency_key_on_an_already_succeeded_payment_is_rejected(): void
    {
        $this->postJson("/api/deals/{$this->deal->id}/confirm-payment", ['idempotencyKey' => 'key-1'])
            ->assertOk();

        $response = $this->postJson("/api/deals/{$this->deal->id}/confirm-payment", ['idempotencyKey' => 'key-2']);

        $response->assertStatus(409);
        $response->assertJsonPath('errorCode', 'idempotency_key_mismatch');

        // Nothing about the original, already-succeeded payment changed.
        $this->assertSame('key-1', $this->payment->refresh()->idempotency_key);
        $this->assertSame('paid', $this->deal->refresh()->status);
    }

    public function test_confirming_without_an_initialized_payment_is_rejected(): void
    {
        $this->payment->delete();

        $response = $this->postJson("/api/deals/{$this->deal->id}/confirm-payment", ['idempotencyKey' => 'key-1']);

        $response->assertStatus(409);
        $response->assertJsonPath('errorCode', 'payment_not_initialized');
    }
}

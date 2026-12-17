<?php

namespace Tests\Feature;

use App\Mail\PaidSuccessfullyEmail;
use App\Mail\PaymentRecordEmail;
use App\Models\Payer;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    private Payer $payer;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['fio.account_number' => '2501234567/2010']);
        $this->payer = Payer::create(['firstName' => 'Eva', 'lastName' => 'Černá', 'email' => 'eva@example.com']);
        $this->token = User::factory()->create(['role' => 'admin'])->createToken('mcp')->plainTextToken;
    }

    private function rpc(string $method, array $params = [], ?string $token = null)
    {
        return $this->withToken($token ?? $this->token)->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params,
        ]);
    }

    private function tool(string $name, array $arguments = [], bool $error = false)
    {
        $result = $this->rpc('tools/call', ['name' => $name, 'arguments' => (object) $arguments])->assertOk()->json('result');
        $this->assertSame($error, $result['isError'], $result['content'][0]['text']);

        return $error ? $result['content'][0]['text'] : json_decode($result['content'][0]['text'], true);
    }

    public function test_requires_an_admin_token()
    {
        $this->postJson('/mcp', [])->assertUnauthorized();
        $this->rpc('tools/list', [], 'nonsense')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $user = User::factory()->create(['role' => 'user']);
        $this->rpc('tools/list', [], $user->createToken('authToken')->plainTextToken)->assertForbidden();
    }

    public function test_lists_all_tools()
    {
        $this->assertCount(9, $this->rpc('tools/list')->assertOk()->json('result.tools'));
    }

    public function test_creates_a_payment_and_emails_the_payer()
    {
        $payment = $this->tool('create_payment', ['title' => 'Večeře', 'payers' => [['id' => $this->payer->id, 'amount' => 165.5]]]);

        $this->assertSame('Večeře', $payment['title']);
        $this->assertEquals(165.5, $payment['paymentRecords'][0]['amount']);
        Mail::assertQueued(PaymentRecordEmail::class, 1);

        $this->assertSame('Večeře', $this->tool('list_payments', ['search' => 'eče'])['payments'][0]['title']);
        $this->assertSame(0, $this->tool('list_payments', ['search' => 'nic'])['total']);
        $this->assertSame('Eva Černá', $this->tool('get_payment', ['payment_id' => $payment['id']])['paymentRecords'][0]['payer']['fullName']);
        $this->assertEquals(165.5, $this->tool('list_payers')[0]['status']['unpaid']['amount']);
        $this->assertSame('Večeře', $this->tool('get_payer', ['payer_id' => $this->payer->id])['paymentRecords'][0]['payment']['title']);
        $this->assertEquals(165.5, $this->tool('get_stats')['unpaid']['amount']);
        $this->assertSame([], $this->tool('list_period_payments'));
    }

    public function test_rejects_invalid_payments()
    {
        $this->tool('create_payment', ['title' => 'X', 'payers' => []], true);
        $this->tool('create_payment', ['title' => 'X', 'payers' => [['id' => 999, 'amount' => 10]]], true);
        $this->tool('create_payment', ['title' => 'X', 'payers' => [['id' => $this->payer->id, 'amount' => -5]]], true);
        $this->assertSame(0, Payment::count());
        Mail::assertNothingOutgoing();
    }

    public function test_marks_a_record_as_paid_only_once()
    {
        $payment = Payment::create(['title' => 'Kino']);
        $record = PaymentRecord::create(['payer_id' => $this->payer->id, 'payment_id' => $payment->id, 'amount' => 200]);

        $this->assertNotNull($this->tool('mark_payment_record_paid', ['payment_record_id' => $record->id])['paidAt']);
        $this->tool('mark_payment_record_paid', ['payment_record_id' => $record->id], true);
        Mail::assertQueued(PaidSuccessfullyEmail::class, 1);
    }

    public function test_adds_and_deducts_credit()
    {
        $this->tool('add_credit', ['payer_id' => $this->payer->id, 'amount' => 500, 'description' => 'Vklad']);
        $result = $this->tool('add_credit', ['payer_id' => $this->payer->id, 'amount' => -120, 'description' => 'Oprava']);
        $this->assertEquals(380, $result['creditSum']);
    }

    public function test_rest_endpoints_still_work()
    {
        $this->withToken($this->token)->postJson('/admin/payments', [
            'title' => 'Bowling', 'payers' => [['id' => $this->payer->id, 'amount' => 300]],
        ])->assertOk();
        $record = PaymentRecord::firstOrFail();
        $this->withToken($this->token)->postJson("/admin/payment-record/{$record->id}/pay")->assertOk();
        $this->withToken($this->token)->postJson("/admin/payment-record/{$record->id}/pay")->assertStatus(400);
        Mail::assertQueued(PaymentRecordEmail::class, 1);
        Mail::assertQueued(PaidSuccessfullyEmail::class, 1);
    }

    public function test_token_command()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->assertSame(0, Artisan::call('mcp:token', ['email' => $admin->email]));
        $this->app['auth']->forgetGuards();
        $this->rpc('tools/list', [], trim(Artisan::output()))->assertOk();

        $this->artisan('mcp:token', ['email' => $admin->email, '--revoke' => true])->assertSuccessful();
        $this->assertSame(0, $admin->tokens()->count());

        $user = User::factory()->create(['role' => 'user']);
        $this->artisan('mcp:token', ['email' => $user->email])->assertFailed();
    }
}

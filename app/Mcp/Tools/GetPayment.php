<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_payment')]
#[IsReadOnly]
#[Description('One payment with the record of every payer: amount, record id and paidAt (null = unpaid).')]
class GetPayment extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['payment_id' => 'required|integer|exists:payments,id']);
        $payment = Payment::with('paymentRecords.payer')->findOrFail($data['payment_id']);

        return Response::json(PaymentResource::make($payment)->resolve());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'payment_id' => $schema->integer()->description('Payment id from list_payments.')->required(),
        ];
    }
}

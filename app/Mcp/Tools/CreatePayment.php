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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create_payment')]
#[IsDestructive(false)]
#[Description('Creates a payment and immediately e-mails every payer a payment request with a QR code; payers with enough credit are charged from it instead. Cannot be undone here, so confirm the title, people and amounts with the user first.')]
class CreatePayment extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'payers' => 'required|array|min:1',
            'payers.*.id' => 'required|integer|distinct|exists:payers,id',
            'payers.*.amount' => 'required|numeric|gt:0',
        ]);
        $payment = Payment::createForPayers($data['title'], $data['description'] ?? null, $data['payers']);

        return Response::json(PaymentResource::make($payment->load('paymentRecords.payer'))->resolve());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Short title shown to payers, in Czech.')->required(),
            'description' => $schema->string()->description('Optional note for payers.'),
            'payers' => $schema->array()->items($schema->object([
                'id' => $schema->integer()->description('Payer id from list_payers.')->required(),
                'amount' => $schema->number()->description('Amount in CZK this person pays.')->required(),
            ]))->description('Who pays and how much; each payer once.')->required(),
        ];
    }
}

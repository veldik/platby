<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PaymentRecordResource;
use App\Models\PaymentRecord;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('mark_payment_record_paid')]
#[IsDestructive(false)]
#[Description('Marks one payer\'s payment record as paid (e.g. paid in cash) and e-mails them a confirmation. Cannot be undone here, so confirm with the user first.')]
class MarkPaymentRecordPaid extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['payment_record_id' => 'required|integer|exists:payment_records,id']);
        $record = PaymentRecord::with('payment', 'payer')->findOrFail($data['payment_record_id']);

        if ($record->paid_at) {
            return Response::error('Platební záznam je již zaplacen.');
        }

        return Response::json(PaymentRecordResource::make($record->markAsPaid())->resolve());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'payment_record_id' => $schema->integer()->description('Id of the payment record (not of the payment) from get_payment or get_payer.')->required(),
        ];
    }
}

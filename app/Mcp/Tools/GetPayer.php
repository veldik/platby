<?php

namespace App\Mcp\Tools;

use App\Http\Resources\CreditResource;
use App\Http\Resources\PayerResource;
use App\Http\Resources\PaymentRecordResource;
use App\Models\Payer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_payer')]
#[IsReadOnly]
#[Description('One payer with all their payment records (paidAt null = unpaid) and credit movements, newest first.')]
class GetPayer extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['payer_id' => 'required|integer|exists:payers,id']);
        $payer = Payer::with('paymentRecords.payment', 'credits')->findOrFail($data['payer_id']);

        return Response::json([
            'payer' => PayerResource::make($payer)->resolve(),
            'paymentRecords' => PaymentRecordResource::collection($payer->paymentRecords->sortByDesc('created_at')->values())->resolve(),
            'credits' => CreditResource::collection($payer->credits->sortByDesc('created_at')->values())->resolve(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'payer_id' => $schema->integer()->description('Payer id from list_payers.')->required(),
        ];
    }
}

<?php

namespace App\Mcp\Tools;

use App\Models\Payer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('add_credit')]
#[IsDestructive(false)]
#[Description('Adds credit to a payer, or deducts it when the amount is negative. Returns the new balance. Confirm with the user first.')]
class AddCredit extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'payer_id' => 'required|integer|exists:payers,id',
            'amount' => 'required|numeric|not_in:0',
            'description' => 'required|string|max:255',
        ]);
        $payer = Payer::findOrFail($data['payer_id']);
        $payer->credits()->create(['amount' => $data['amount'], 'description' => $data['description']]);

        return Response::json(['payer' => $payer->fullName(), 'creditSum' => $payer->creditSum()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'payer_id' => $schema->integer()->description('Payer id from list_payers.')->required(),
            'amount' => $schema->number()->description('Amount in CZK, negative to deduct.')->required(),
            'description' => $schema->string()->description('Reason shown to the payer, in Czech, e.g. "Vklad v hotovosti".')->required(),
        ];
    }
}

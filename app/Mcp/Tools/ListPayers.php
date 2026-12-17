<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PayerResource;
use App\Models\Payer;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_payers')]
#[IsReadOnly]
#[Description('Lists all payers with their id, e-mail, paid/unpaid totals and credit balance. Use it to find payer ids and to see who owes money.')]
class ListPayers extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json(PayerResource::collection(Payer::with('paymentRecords', 'credits')->get())->resolve());
    }
}

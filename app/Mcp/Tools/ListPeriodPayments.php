<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PeriodPaymentResource;
use App\Models\PeriodPayment;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_period_payments')]
#[IsReadOnly]
#[Description('Lists recurring payments with their schedule (cron), next run and the amount of every payer.')]
class ListPeriodPayments extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json(PeriodPaymentResource::collection(PeriodPayment::with('periodPayers.payer')->get())->resolve());
    }
}

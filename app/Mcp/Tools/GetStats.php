<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\StatsController;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stats')]
#[IsReadOnly]
#[Description('Overall totals: paid and unpaid amounts, number of payers and payments, credit balance.')]
class GetStats extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json(app(StatsController::class)->index()->getData(true)['data']);
    }
}

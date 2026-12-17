<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\AddCredit;
use App\Mcp\Tools\CreatePayment;
use App\Mcp\Tools\GetPayer;
use App\Mcp\Tools\GetPayment;
use App\Mcp\Tools\GetStats;
use App\Mcp\Tools\ListPayers;
use App\Mcp\Tools\ListPayments;
use App\Mcp\Tools\ListPeriodPayments;
use App\Mcp\Tools\MarkPaymentRecordPaid;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Platby')]
#[Version('1.0.0')]
#[Instructions('Administration of shared payments: who owes what, payment requests and prepaid credit. Amounts are in CZK, texts are Czech. A payment has one payment record per payer. Find ids with list_payers and list_payments. Creating a payment and marking a record as paid send real e-mails, so confirm the details with the user before calling them.')]
class PlatbyServer extends Server
{
    protected array $tools = [
        GetStats::class,
        ListPayers::class,
        GetPayer::class,
        ListPayments::class,
        GetPayment::class,
        ListPeriodPayments::class,
        CreatePayment::class,
        MarkPaymentRecordPaid::class,
        AddCredit::class,
    ];
}

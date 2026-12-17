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

#[Name('list_payments')]
#[IsReadOnly]
#[Description('Lists payments, newest first, 15 per page, with how much is paid and unpaid. Optionally filters by title.')]
class ListPayments extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'search' => 'nullable|string|max:255',
            'page' => 'nullable|integer|min:1',
        ]);
        $payments = Payment::with('paymentRecords')
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->paginate(15, ['*'], 'page', $data['page'] ?? 1);

        return Response::json([
            'payments' => $payments->getCollection()->map(
                fn (Payment $payment) => collect(PaymentResource::make($payment)->resolve())->except('paymentRecords')
            ),
            'page' => $payments->currentPage(),
            'lastPage' => $payments->lastPage(),
            'total' => $payments->total(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of the payment title.'),
            'page' => $schema->integer()->description('Page number, starts at 1.'),
        ];
    }
}

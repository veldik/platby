<?php

namespace App\Models;

use App\Jobs\SendPaymentRecordJob;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'title',
        'description'
    ];

    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('order', function ($query) {
            $query->orderBy('created_at', 'desc');
        });

        static::deleting(function ($payment) {
            $payment->paymentRecords()->delete();
        });
    }

    public function paymentRecords()
    {
        return $this->hasMany(PaymentRecord::class);
    }

    /**
     * Vytvoří platbu se záznamem pro každého platiče a rozešle e-maily
     * (nebo rovnou strhne kredit, když ho má platič dost).
     *
     * @param array<int, array{id: int, amount: float}> $payers
     */
    public static function createForPayers(string $title, ?string $description, array $payers): self
    {
        $payment = self::create([
            'title' => $title,
            'description' => $description,
        ]);

        foreach ($payers as $payer) {
            $paymentRecord = PaymentRecord::create([
                'payer_id' => $payer['id'],
                'payment_id' => $payment['id'],
                'amount' => $payer['amount'],
            ]);
            SendPaymentRecordJob::dispatch($payer['id'], $payment['id'], $paymentRecord['id'], $payer['amount']);
        }

        return $payment;
    }
}

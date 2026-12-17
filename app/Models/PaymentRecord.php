<?php

namespace App\Models;

use App\Mail\PaidSuccessfullyEmail;
use App\Utils\ReplacementUtil;
use Defr\QRPlatba\QRPlatba;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class PaymentRecord extends Model
{
    protected $fillable = [
        'payer_id',
        'payment_id',
        'amount',
        'paid_at',
    ];

    use HasFactory;

    public function payer()
    {
        return $this->belongsTo(Payer::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function getQRCode()
    {
        $qrPlatba = new QRPlatba();
        $qrPlatba->setAccount(config('fio.account_number'))
            ->setVariableSymbol($this->id)
            ->setMessage($this->payment->title . ' - ' . $this->payer->fullName())
            ->setAmount($this->amount)
            ->setCurrency('CZK')
            ->setDueDate(new \DateTime());

        return $qrPlatba->getDataUri();
    }

    public function payByCredits()
    {
        $this->payer->credits()->create([
            'amount' => -$this->amount,
            'description' => 'Strhnuto platbou ' . $this->payment->title,
        ]);

        $this->paid_at = now();
        $this->save();

        return $this;
    }

    /** Ručně označí záznam jako zaplacený a pošle platiči potvrzení. */
    public function markAsPaid()
    {
        $this->paid_at = now();
        $this->save();

        Mail::to($this->payer->email)->send(new PaidSuccessfullyEmail([
            'id' => $this->id,
            'title' => $this->payment->title,
            'description' => $this->payment->description ?? null,
            'name' => $this->payer->fullName(),
            'email' => $this->payer->email,
            'amount' => ReplacementUtil::formatCurrency($this->amount),
            'account_number' => config('fio.account_number'),
            'variable_symbol' => $this->id,
        ]));

        return $this;
    }
}

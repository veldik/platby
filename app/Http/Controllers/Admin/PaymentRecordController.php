<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentRecordResource;
use App\Mail\PaymentRecordEmail;
use App\Models\PaymentRecord;
use Defr\QRPlatba\QRPlatba;

class PaymentRecordController extends Controller
{

    public function show(PaymentRecord $paymentRecord)
    {
        $record = PaymentRecord::with('payment', 'payer')->where('id', $paymentRecord->id)->first();

        return PaymentRecordResource::make($record);
    }

    public function pay(PaymentRecord $paymentRecord)
    {
        if ($paymentRecord->paid_at) {
            return response()->json(['status' => 'error', 'message' => 'Platební záznam je již zaplacen.'], 400);
        }

        $paymentRecord->markAsPaid();

        return response()->json(['status' => 'ok']);
    }

    public function qrCode(PaymentRecord $paymentRecord)
    {
        if ($paymentRecord->paid_at) {
            return response()->json(['status' => 'error', 'message' => 'Platební záznam je již zaplacen.'], 400);
        }

        return response()->json(['data' => [
            'qrcode' => $paymentRecord->getQRCode(),
            'amount' => $paymentRecord->amount,
            'variableSymbol' => $paymentRecord->id,
            'accountNumber' => config('fio.account_number'),
        ]]);
    }
}

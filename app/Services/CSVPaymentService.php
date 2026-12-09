<?php

namespace App\Services;

use App\Interfaces\PaymentService;
use Illuminate\Support\Facades\File;

/**
 * The demo "payment": it charges nothing and records the booking's payment in a CSV per user. Card data is never
 * stored: only the last four digits, like a receipt.
 */
class CSVPaymentService implements PaymentService
{
    public function tryPayment($card, $amount): bool
    {
        $path = storage_path('app/private/payments/'.(int) $card['user_id'].'/');
        $fileName = 'payments.csv';

        if(!File::isDirectory($path)){
            File::makeDirectory($path, 0750, true, true);
        }

        $columns = null;
        if(!file_exists($path.$fileName)) {
            $columns = array('Date', 'Card', 'Card Name', 'Amount (cents)', 'User Id', 'Room Id');
        }

        $file = fopen($path.$fileName, 'a');

        if($columns !== null) {
            fputcsv($file, $columns);
        }

        fputcsv($file, [
            now()->toIso8601String(),
            '**** '.substr(preg_replace('/\D/', '', (string) $card['card_number']), -4),
            $card['card_owner'],
            (int) round($amount),
            (int) $card['user_id'],
            (int) $card['room_id'],
        ]);
        fclose($file);

        return true;
    }
}

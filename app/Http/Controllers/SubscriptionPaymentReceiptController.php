<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionPaymentReceiptController extends Controller
{
    public function __invoke(SubscriptionPayment $subscriptionPayment): StreamedResponse
    {
        abort_if(blank($subscriptionPayment->receipt_path), 404);

        $disk = Storage::disk(SubscriptionPayment::receiptDisk());

        abort_unless($disk->exists($subscriptionPayment->receipt_path), 404);

        return $disk->download(
            $subscriptionPayment->receipt_path,
            basename($subscriptionPayment->receipt_path),
        );
    }
}

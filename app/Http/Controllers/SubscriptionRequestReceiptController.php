<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Models\SubscriptionRequest;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionRequestReceiptController extends Controller
{
    public function __invoke(SubscriptionRequest $subscriptionRequest): StreamedResponse
    {
        $disk = Storage::disk(SubscriptionPayment::receiptDisk());

        abort_unless($disk->exists($subscriptionRequest->receipt_path), 404);

        return $disk->download($subscriptionRequest->receipt_path, basename($subscriptionRequest->receipt_path));
    }
}

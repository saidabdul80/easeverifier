<?php

namespace App\Http\Controllers;

use App\Models\NaijaKitchenPayment;
use App\Services\NaijaKitchen\KitchenCheckout;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The page people land on after paying in their browser. It sends them back to the app.
 */
class NaijaKitchenPaidController extends Controller
{
    public function __invoke(Request $request, KitchenCheckout $checkout): View
    {
        $reference = $request->query('reference');
        $payment = is_string($reference) ? NaijaKitchenPayment::query()->where('reference', $reference)->first() : null;

        return view('naija-kitchen-paid', ['paid' => $payment && $checkout->confirm($payment)->status === NaijaKitchenPayment::PAID]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    const EUR_TO_FCFA = 655.957; // fixed official rate

    const SERVICES = ['electricity', 'water', 'school', 'pharmacy', 'basket'];

    // DEMO bills for electricity and water. A real app would fetch them from CEET / TdE.
    // For the other services the user types the amount.
    const FIXED_BILLS = ['electricity' => 25.00, 'water' => 12.00];

    // Text used in the SMS sent to the family
    const SMS_TEXT = [
        'electricity' => "d'électricité (CEET)",
        'water' => "d'eau (TdE)",
        'school' => 'de scolarité',
        'pharmacy' => 'à la pharmacie',
        'basket' => 'de panier alimentaire',
    ];

    // Price calculation. Change the fee rules here (e.g. a 3% commission) if you decide to.
    private function quoteFor(Request $request, string $service, $typedAmount): array
    {
        $amount = self::FIXED_BILLS[$service] ?? (float) $typedAmount;
        abort_if($amount <= 0, 422, 'Montant invalide.');

        $fee = $request->user()->is_premium ? 0.0 : 0.50; // Famille+ = no fees
        $total = $amount + $fee;

        return [
            'amount_eur' => $amount,
            'fee_eur' => $fee,
            'total_eur' => $total,
            'amount_fcfa' => (int) round($amount * self::EUR_TO_FCFA),
            'total_fcfa' => (int) round($total * self::EUR_TO_FCFA),
        ];
    }

    public function quote(Request $request)
    {
        $data = $request->validate([
            'service' => 'required|in:' . implode(',', self::SERVICES),
            'amount' => 'nullable|numeric|min:1|max:5000',
        ]);

        return $this->quoteFor($request, $data['service'], $data['amount'] ?? null);
    }

    public function index(Request $request)
    {
        return $request->user()->payments()->with('recipient')->latest()->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'recipient_id' => 'required|exists:recipients,id',
            'service' => 'required|in:' . implode(',', self::SERVICES),
            'reference_number' => 'required|string|max:60',
            'details' => 'nullable|string|max:120',
            'amount_eur' => 'nullable|numeric|min:1|max:5000',
        ]);

        // findOrFail on the user's own recipients: nobody can pay for someone else's recipient
        $recipient = $request->user()->recipients()->findOrFail($data['recipient_id']);
        $q = $this->quoteFor($request, $data['service'], $data['amount_eur'] ?? null);
        $now = now()->toIso8601String();

        // DEMO: the fake provider succeeds instantly, so we go straight to "delivered".
        // In real life each status arrives later through the payment partner's webhooks.
        $events = collect(['initiated', 'paid', 'transmitted', 'delivered'])
            ->map(fn ($status) => ['status' => $status, 'at' => $now])
            ->all();

        $payment = $request->user()->payments()->create([
            'recipient_id' => $recipient->id,
            'service' => $data['service'],
            'reference_number' => $data['reference_number'],
            'details' => $data['details'] ?? null,
            'amount_eur' => $q['amount_eur'],
            'fee_eur' => $q['fee_eur'],
            'total_eur' => $q['total_eur'],
            'amount_fcfa' => $q['amount_fcfa'],
            'total_fcfa' => $q['total_fcfa'],
            'status' => 'delivered',
            'reference' => 'AHO-' . strtoupper(Str::random(8)),
            'events' => $events,
        ]);

        // DEMO: instead of sending a real SMS, we write it in storage/logs/laravel.log
        $what = self::SMS_TEXT[$data['service']];
        Log::info("SMS to {$recipient->phone}: Bonjour {$recipient->name} ! "
            . "{$request->user()->name} a payé {$q['amount_fcfa']} FCFA {$what} pour vous. "
            . 'Répondez OUI pour confirmer.');

        return response()->json($payment->load('recipient'), 201);
    }

    // Simulates the family replying "OUI" by SMS.
    public function confirm(Request $request, Payment $payment)
    {
        abort_if($payment->user_id !== $request->user()->id, 403);

        if ($payment->status !== 'confirmed') {
            $events = $payment->events;
            $events[] = ['status' => 'confirmed', 'at' => now()->toIso8601String()];
            $payment->update(['status' => 'confirmed', 'events' => $events]);
        }

        return $payment->load('recipient');
    }
}

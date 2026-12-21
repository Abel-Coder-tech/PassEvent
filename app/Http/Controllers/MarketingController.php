<?php

namespace App\Http\Controllers;

use App\Models\MarketingAchat;
use App\Services\FedapayService;
use App\Services\MarketingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketingController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return view('admin.marketing.index', [
            'smsPacks' => config('marketing.sms'),
            'emailPack' => MarketingService::packEmail(),
            'emailGratuit' => (int) config('marketing.email.gratuit_par_evenement', 500),
            'soldes' => [
                'sms' => MarketingService::solde($user->id, 'sms'),
                'email' => MarketingService::solde($user->id, 'email'),
            ],
            'achats' => MarketingAchat::where('user_id', $user->id)->latest()->get(),
        ]);
    }

    public function commander(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:sms,email',
            'pack' => 'required|string|max:30',
        ]);

        if ($validated['type'] === 'sms') {
            $pack = MarketingService::packSms($validated['pack']);
        } else {
            $pack = $validated['pack'] === 'email2000' ? MarketingService::packEmail() : null;
        }

        if (! $pack) {
            throw ValidationException::withMessages(['pack' => 'Pack invalide.']);
        }

        $achat = MarketingAchat::create([
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'pack' => $validated['pack'],
            'quantite' => (int) $pack['quantite'],
            'montant' => (float) $pack['prix'],
            'statut' => MarketingAchat::STATUT_ATTENTE,
            'reference_paiement' => 'MKT-'.strtoupper(Str::random(10)),
        ]);

        return redirect()->route('admin.marketing.checkout', $achat->reference_paiement);
    }

    public function checkout(string $reference)
    {
        $achat = MarketingAchat::where('reference_paiement', $reference)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($achat->estPaye()) {
            return redirect()->route('admin.marketing.index')->with('success', 'Ce pack est déjà payé.');
        }

        $fedapay = app(FedapayService::class);

        return view('admin.marketing.paiement', [
            'achat' => $achat,
            'publicKey' => $fedapay->getPublicKey(),
            'sandbox' => $fedapay->isSandbox(),
        ]);
    }

    public function callback(Request $request)
    {
        $reference = (string) $request->query('reference', '');
        $transactionId = (string) $request->query('id', '');

        // Seule la réponse de l'API FedaPay fait foi, jamais le statut de l'URL.
        $transaction = $transactionId !== '' ? app(FedapayService::class)->getTransaction($transactionId) : null;
        $achat = MarketingService::confirmer($transaction);

        if (! $achat || $achat->reference_paiement !== $reference) {
            return redirect()->route('admin.marketing.index')
                ->with('error', 'Le paiement n\'a pas pu être confirmé. S\'il a été débité, vos crédits seront ajoutés automatiquement.');
        }

        return redirect()->route('admin.marketing.index')
            ->with('success', "Pack {$achat->pack} activé : {$achat->quantite} crédits.");
    }
}

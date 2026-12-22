<?php

namespace App\Http\Controllers;

use App\Models\Referrer;
use App\Models\Referral;
use App\Models\Property;
use App\Models\Operation;
use App\Models\Client;
use Illuminate\Http\Request;

class ReferrerController extends Controller
{
    public function index(Request $request)
    {
        $query = Referrer::withCount('referrals');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $referrers = $query->latest()->paginate(12)->withQueryString();

        $stats = [
            'total' => Referrer::count(),
            'active' => Referrer::where('status', 'active')->count(),
            'referrals' => Referral::count(),
            'paid' => Referral::where('status', 'pagado')->sum('commission_amount'),
        ];

        return view('referrers.index', compact('referrers', 'stats'));
    }

    public function create()
    {
        return view('referrers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'type' => 'required|in:portero,vecino,broker_hipotecario,cliente_pasado,comisionista,otro',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'in:active,inactive',
            'birth_day' => 'nullable|integer|min:1|max:31',
            'birth_month' => 'nullable|integer|min:1|max:12',
        ]);
        $validated['birth_date'] = \App\Support\Cumpleanos::deDiaMes($validated['birth_day'] ?? null, $validated['birth_month'] ?? null);
        unset($validated['birth_day'], $validated['birth_month']);

        Referrer::create($validated);
        return redirect()->route('referrers.index')->with('success', 'Comisionista creado exitosamente');
    }

    public function show(string $id)
    {
        $referrer = Referrer::withCount('referrals')->findOrFail($id);
        $referrals = Referral::where('referrer_id', $id)
            ->with(['property', 'operation', 'client'])
            ->latest()
            ->paginate(10);

        $properties = Property::orderBy('title')->get(['id', 'title']);
        $operations = Operation::whereIn('status', ['active', 'in_progress'])->latest()->get(['id', 'type', 'stage', 'property_id']);
        $clients = Client::orderBy('name')->get(['id', 'name']);

        return view('referrers.show', compact('referrer', 'referrals', 'properties', 'operations', 'clients'));
    }

    public function edit(string $id)
    {
        $referrer = Referrer::findOrFail($id);
        return view('referrers.edit', compact('referrer'));
    }

    public function update(Request $request, string $id)
    {
        $referrer = Referrer::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'type' => 'required|in:portero,vecino,broker_hipotecario,cliente_pasado,comisionista,otro',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'in:active,inactive',
            'birth_day' => 'nullable|integer|min:1|max:31',
            'birth_month' => 'nullable|integer|min:1|max:12',
        ]);
        $validated['birth_date'] = \App\Support\Cumpleanos::deDiaMes($validated['birth_day'] ?? null, $validated['birth_month'] ?? null);
        unset($validated['birth_day'], $validated['birth_month']);

        $referrer->update($validated);
        return redirect()->route('referrers.edit', $referrer)->with('success', 'Comisionista actualizado exitosamente');
    }

    public function destroy(string $id)
    {
        $referrer = Referrer::findOrFail($id);
        $referrer->delete();
        return redirect()->route('referrers.index')->with('success', 'Comisionista eliminado exitosamente');
    }

    public function storeReferral(Request $request, string $referrerId)
    {
        $referrer = Referrer::findOrFail($referrerId);

        $validated = $request->validate([
            'referral_type' => 'required|in:trajo_propietario,trajo_cliente',
            'referred_name' => 'required|string|max:255',
            'referred_phone' => 'nullable|string|max:20',
            'referred_context' => 'nullable|string',
            'property_id' => 'nullable|exists:properties,id',
            'commission_percentage' => 'required|numeric|between:0,100',
            'notes' => 'nullable|string',
        ]);

        $validated['referrer_id'] = $referrer->id;
        $validated['status'] = 'registrado';
        $validated['commission_amount'] = 0;

        Referral::create($validated);
        $referrer->increment('total_referrals');

        return redirect()->route('referrers.show', $referrer)->with('success', 'Referido registrado exitosamente');
    }

    public function updateReferralStatus(Request $request, string $referralId)
    {
        $referral = Referral::with(['operation', 'referrer'])->findOrFail($referralId);

        $validated = $request->validate([
            'status' => 'required|in:registrado,en_proceso,por_pagar,pagado',
        ]);

        $newStatus = $validated['status'];

        // When moving to por_pagar, calculate commission from linked operation
        if ($newStatus === 'por_pagar' && $referral->operation && $referral->operation->commission_amount) {
            $amount = round($referral->operation->commission_amount * $referral->commission_percentage / 100, 2);
            $referral->update([
                'status' => 'por_pagar',
                'commission_amount' => $amount,
            ]);
        } elseif ($newStatus === 'pagado' && !$referral->paid_at) {
            // When paying, record date and add to referrer's total
            $referral->update([
                'status' => 'pagado',
                'paid_at' => now(),
            ]);
            $referral->referrer->increment('total_earned', $referral->commission_amount);
        } else {
            $referral->update(['status' => $newStatus]);
        }

        return redirect()->back()->with('success', 'Estado actualizado');
    }

    public function linkReferral(Request $request, string $referralId)
    {
        $referral = Referral::findOrFail($referralId);

        $validated = $request->validate([
            'property_id' => 'nullable|exists:properties,id',
            'operation_id' => 'nullable|exists:operations,id',
            'client_id' => 'nullable|exists:clients,id',
        ]);

        // Only update non-null values
        $updates = array_filter($validated, fn($v) => $v !== null && $v !== '');
        if (!empty($updates)) {
            $referral->update($updates);
        }

        return redirect()->back()->with('success', 'Referido vinculado exitosamente');
    }
}

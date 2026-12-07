<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Medicine;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Http\Request;

class PurchaseRequestController extends Controller
{
    /**
     * Create a new Purchase Request (typically for Critical or Low Stock medicines).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'medicine_id'        => ['required', 'exists:medicines,id'],
            'requested_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'supplier'           => ['nullable', 'string', 'max:255'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ]);

        $medicine = Medicine::findOrFail($validated['medicine_id']);
        $medicine->syncStockFromBatches();
        $medicine->refresh();

        $priority = $medicine->stock <= 0
            ? 'Critical'
            : ($medicine->stock <= $medicine->reorder_level ? 'Low Stock' : 'Restock');

        $nurseName = auth()->user()
            ? trim(auth()->user()->first_name . ' ' . auth()->user()->last_name)
            : 'Nurse Admin';

        $pr = PurchaseRequest::create([
            'pr_number'          => PurchaseRequest::nextPrNumber(),
            'medicine_id'        => $medicine->id,
            'medicine_name'      => $medicine->name,
            'unit'               => $medicine->unit,
            'current_stock'      => $medicine->stock,
            'reorder_level'      => $medicine->reorder_level,
            'requested_quantity' => (int) $validated['requested_quantity'],
            'priority'           => $priority,
            'supplier'           => $validated['supplier'] ?: 'Municipal RHU / DOH Supply',
            'status'             => 'Pending',
            'notes'              => $validated['notes'] ?? null,
            'requested_by'       => $nurseName,
        ]);

        foreach (User::where('role', 'nurse')->where('status', 'active')->get(['id']) as $nurse) {
            AppNotification::create([
                'user_id' => $nurse->id,
                'type'    => $priority === 'Critical' ? 'error' : 'warning',
                'title'   => "Purchase Request Created ({$pr->pr_number})",
                'message' => "{$nurseName} created a {$priority} Purchase Request for {$medicine->name} (+{$pr->requested_quantity} {$medicine->unit}, current stock: {$medicine->stock}).",
            ]);
        }

        return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
            ->with('success', "Purchase Request {$pr->pr_number} created for {$medicine->name} ({$pr->requested_quantity} {$medicine->unit}).");
    }

    /**
     * Update a Purchase Request status (Pending -> Approved -> Ordered -> Cancelled).
     */
    public function updateStatus(Request $request, PurchaseRequest $purchaseRequest)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:Pending,Approved,Ordered,Cancelled'],
        ]);

        if ($purchaseRequest->status === 'Received') {
            return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
                ->with('error', "Purchase Request {$purchaseRequest->pr_number} has already been received into inventory.");
        }

        $purchaseRequest->update(['status' => $validated['status']]);

        return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
            ->with('success', "Purchase Request {$purchaseRequest->pr_number} updated to {$validated['status']}.");
    }

    /**
     * Mark Purchase Request as Received and automatically create a new FEFO MedicineBatch.
     */
    public function receive(Request $request, PurchaseRequest $purchaseRequest)
    {
        if ($purchaseRequest->status === 'Received') {
            return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
                ->with('error', "Purchase Request {$purchaseRequest->pr_number} was already received.");
        }

        $validated = $request->validate([
            'received_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'batch_number'      => ['nullable', 'string', 'max:64'],
            'release_date'      => ['required', 'date'],
            'expiration_date'   => ['required', 'date', 'after:today', 'after_or_equal:release_date'],
        ], [
            'expiration_date.after' => 'Received batch expiration date must be in the future.',
        ]);

        $medicine = $purchaseRequest->medicine;
        if (!$medicine) {
            return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
                ->with('error', 'Linked medicine no longer exists.');
        }

        $seq = $medicine->batches()->count() + 1;
        $batchNumber = !empty($validated['batch_number'])
            ? trim($validated['batch_number'])
            : 'BATCH-' . str_pad((string) $medicine->id, 3, '0', STR_PAD_LEFT) . '-' . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);

        $medicine->batches()->create([
            'batch_number'     => $batchNumber,
            'quantity'         => (int) $validated['received_quantity'],
            'initial_quantity' => (int) $validated['received_quantity'],
            'release_date'     => $validated['release_date'],
            'expiration_date'  => $validated['expiration_date'],
        ]);

        $medicine->syncStockFromBatches();

        $purchaseRequest->update([
            'status'                => 'Received',
            'received_batch_number' => $batchNumber,
            'received_at'           => now(),
        ]);

        return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
            ->with('success', "Received {$purchaseRequest->pr_number}: added {$validated['received_quantity']} {$medicine->unit} of {$medicine->name} as new FEFO batch {$batchNumber} (Exp: {$validated['expiration_date']}).");
    }

    /**
     * Delete a Purchase Request.
     */
    public function destroy(PurchaseRequest $purchaseRequest)
    {
        $num = $purchaseRequest->pr_number;
        $purchaseRequest->delete();

        return redirect()->route('nurse.inventory', ['tab' => 'purchase-requests'])
            ->with('success', "Purchase Request {$num} deleted.");
    }
}

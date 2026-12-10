<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MedicineController extends Controller
{
    public static function defaultCategories(): array
    {
        return [
            'Acid Reducer',
            'Analgesic / Antipyretic',
            'Antacid',
            'Antibiotic',
            'Antidiabetic',
            'Antidiarrheal / Rehydration',
            'Antihistamine',
            'Antihypertensive',
            'Cough and Cold',
            'Cough Medicine',
            'Deworming',
            'First Aid',
            'Herbal Medicine',
            'Herbal Medicine / Diuretic',
            'Maternal and Child Health',
            'Pain Reliever',
            'Rehydration',
            'Respiratory Medicine',
            'Supplement',
            'Topical',
            'Topical / Skin Medicine',
            'Vitamins and Supplements',
        ];
    }

    public static function categories(): array
    {
        if (Schema::hasTable('medicine_categories')) {
            $dbCategories = MedicineCategory::orderBy('name', 'asc')->pluck('name')->all();
            if (!empty($dbCategories)) {
                sort($dbCategories, SORT_NATURAL | SORT_FLAG_CASE);
                return $dbCategories;
            }
        }

        $categories = self::defaultCategories();
        sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
        return $categories;
    }

    /**
     * Store a newly created medicine along with its initial batch.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'category'             => ['required', 'string', 'in:' . implode(',', self::categories())],
            'stock'                => ['required', 'integer', 'min:0'],
            'unit'                 => ['required', 'string', 'in:tablets,capsules,bottles,tubes,pieces'],
            'dosage'               => ['nullable', 'string', 'max:255'],
            'dosage_times_per_day' => ['nullable', 'integer', 'min:1', 'max:24'],
            'dosage_days'          => ['nullable', 'integer', 'min:1', 'max:365'],
            'min_age'              => ['nullable', 'integer', 'min:0', 'max:130'],
            'max_age'              => ['nullable', 'integer', 'min:0', 'max:130', 'gte:min_age'],
            'reorder_level'        => ['required', 'integer', 'min:1'],
            'request_limit'        => ['required', 'integer', 'min:1'],
            'release_date'         => ['nullable', 'date'],
            'expiration_date'      => ['nullable', 'date', 'after_or_equal:release_date'],
            'batch_number'         => ['nullable', 'string', 'max:64'],
        ]);

        if (empty($validated['dosage']) && !empty($validated['dosage_times_per_day'])) {
            $times = $validated['dosage_times_per_day'];
            $days = $validated['dosage_days'] ?? 1;
            $validated['dosage'] = "{$times} time(s) a day for {$days} day(s)";
        }

        $batchNumber = $validated['batch_number'] ?? null;
        unset($validated['batch_number']);

        $medicine = Medicine::create($validated);

        if ((int) $validated['stock'] > 0 || !empty($validated['expiration_date']) || !empty($validated['release_date'])) {
            $medicine->batches()->create([
                'batch_number'     => $batchNumber ?: ('BATCH-' . str_pad((string) $medicine->id, 3, '0', STR_PAD_LEFT) . '-01'),
                'quantity'         => (int) $validated['stock'],
                'initial_quantity' => (int) $validated['stock'],
                'release_date'     => $validated['release_date'] ?? null,
                'expiration_date'  => $validated['expiration_date'] ?? null,
            ]);
            $medicine->syncStockFromBatches();
        }

        return redirect()->route('nurse.inventory')->with('success', 'Medicine and initial batch added successfully.');
    }

    /**
     * Update the specified medicine's details without overwriting existing batches.
     */
    public function update(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'category'             => ['required', 'string', 'in:' . implode(',', self::categories())],
            'unit'                 => ['required', 'string', 'in:tablets,capsules,bottles,tubes,pieces'],
            'dosage'               => ['nullable', 'string', 'max:255'],
            'dosage_times_per_day' => ['nullable', 'integer', 'min:1', 'max:24'],
            'dosage_days'          => ['nullable', 'integer', 'min:1', 'max:365'],
            'min_age'              => ['nullable', 'integer', 'min:0', 'max:130'],
            'max_age'              => ['nullable', 'integer', 'min:0', 'max:130', 'gte:min_age'],
            'reorder_level'        => ['required', 'integer', 'min:1'],
            'request_limit'        => ['required', 'integer', 'min:1'],
        ]);

        if (empty($validated['dosage']) && !empty($validated['dosage_times_per_day'])) {
            $times = $validated['dosage_times_per_day'];
            $days = $validated['dosage_days'] ?? 1;
            $validated['dosage'] = "{$times} time(s) a day for {$days} day(s)";
        }

        $medicine->update($validated);

        return redirect()->route('nurse.inventory')->with('success', 'Medicine details updated. Existing batches and expiration dates were preserved.');
    }

    /**
     * Reorder / Restock: add a NEW batch with its own release & expiration date
     * without overwriting older or almost-expired batches.
     */
    public function restock(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'batch_number'    => ['nullable', 'string', 'max:64'],
            'quantity'        => ['required', 'integer', 'min:1'],
            'release_date'    => ['required', 'date'],
            'expiration_date' => ['required', 'date', 'after:today', 'after_or_equal:release_date'],
        ], [
            'expiration_date.after' => 'New restocked batch expiration date must be in the future.',
        ]);

        $seq = $medicine->batches()->count() + 1;
        $batchNumber = !empty($validated['batch_number'])
            ? trim($validated['batch_number'])
            : 'BATCH-' . str_pad((string) $medicine->id, 3, '0', STR_PAD_LEFT) . '-' . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);

        $medicine->batches()->create([
            'batch_number'     => $batchNumber,
            'quantity'         => (int) $validated['quantity'],
            'initial_quantity' => (int) $validated['quantity'],
            'release_date'     => $validated['release_date'],
            'expiration_date'  => $validated['expiration_date'],
        ]);

        $medicine->syncStockFromBatches();

        return redirect()->route('nurse.inventory')
            ->with('success', "Restocked {$medicine->name}: added {$validated['quantity']} {$medicine->unit} under {$batchNumber} (Exp: {$validated['expiration_date']}). Older batches remain separate.");
    }

    /**
     * Edit an individual batch (e.g., adjusting stock or dates of an almost-expired batch).
     */
    public function updateBatch(Request $request, MedicineBatch $batch)
    {
        $validated = $request->validate([
            'batch_number'    => ['nullable', 'string', 'max:64'],
            'quantity'        => ['required', 'integer', 'min:0'],
            'release_date'    => ['nullable', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:release_date'],
        ]);

        $batch->update([
            'batch_number'    => $validated['batch_number'] ?: $batch->batch_number,
            'quantity'        => (int) $validated['quantity'],
            'release_date'    => $validated['release_date'] ?? null,
            'expiration_date' => $validated['expiration_date'] ?? null,
        ]);

        $batch->medicine?->syncStockFromBatches();

        $tab = $request->input('return_tab', 'active');

        return redirect()->route('nurse.inventory', ['tab' => $tab])
            ->with('success', "Batch {$batch->batch_number} updated successfully.");
    }

    /**
     * Dispose / trash an expired batch and record how & where it was disposed.
     */
    public function disposeBatch(Request $request, MedicineBatch $batch)
    {
        $validated = $request->validate([
            'disposal_method'   => ['required', 'string', 'in:' . implode(',', MedicineBatch::DISPOSAL_METHODS)],
            'disposal_location' => ['required', 'string', 'max:255'],
            'disposal_notes'    => ['nullable', 'string', 'max:1000'],
        ]);

        $nurseName = auth()->user()
            ? trim(auth()->user()->first_name . ' ' . auth()->user()->last_name)
            : 'Nurse Admin';

        $batch->update([
            'disposed_at'       => now(),
            'disposal_method'   => $validated['disposal_method'],
            'disposal_location' => $validated['disposal_location'],
            'disposal_notes'    => $validated['disposal_notes'] ?? null,
            'disposed_by'       => $nurseName,
        ]);

        $batch->medicine?->syncStockFromBatches();

        return redirect()->route('nurse.inventory', ['tab' => 'expired'])
            ->with('success', "Disposed expired batch {$batch->batch_number} ({$batch->quantity} units) via {$validated['disposal_method']} and logged in Disposal Log.");
    }

    /**
     * Permanently delete a medicine batch.
     */
    public function destroyBatch(Request $request, MedicineBatch $batch)
    {
        $medicine = $batch->medicine;
        $label = $batch->batch_number ?: ('#' . $batch->id);
        $batch->delete();
        $medicine?->syncStockFromBatches();

        $tab = $request->input('return_tab', 'expired');

        return redirect()->route('nurse.inventory', ['tab' => $tab])
            ->with('success', "Batch {$label} permanently deleted.");
    }

    /**
     * Save Nurse Inventory Parameters.
     */
    public function updateParameters(Request $request)
    {
        $validated = $request->validate([
            'expiring_soon_days'             => ['required', 'integer', 'min:7', 'max:365'],
            'default_reorder_level'          => ['required', 'integer', 'min:1', 'max:1000'],
            'default_request_limit'          => ['required', 'integer', 'min:1', 'max:500'],
            'medicine_request_cooldown_days' => ['required', 'integer', 'min:0', 'max:90'],
            'inactive_account_days'          => ['required', 'integer', 'min:1', 'max:365'],
            'inactivity_warning_days'        => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        foreach ($validated as $key => $val) {
            SystemSetting::setValue($key, $val);
        }

        return redirect()->route('nurse.inventory', ['tab' => 'parameters'])
            ->with('success', 'Inventory parameters updated successfully.');
    }

    /**
     * Add a new Medicine Category (supports AJAX inline add or standard form submit).
     */
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:medicine_categories,name'],
        ], [
            'name.unique' => 'That medicine category already exists.',
        ]);

        $cat = MedicineCategory::create(['name' => trim($validated['name'])]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'    => true,
                'message'    => "Category \"{$cat->name}\" added.",
                'category'   => $cat,
                'categories' => self::categories(),
            ]);
        }

        return redirect()->route('nurse.inventory')->with('success', "Medicine category \"{$cat->name}\" added.");
    }

    /**
     * Rename an existing Medicine Category and sync medicines using it.
     */
    public function updateCategory(Request $request, MedicineCategory $medicineCategory)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:medicine_categories,name,' . $medicineCategory->id],
        ], [
            'name.unique' => 'Another category with that name already exists.',
        ]);

        $oldName = $medicineCategory->name;
        $newName = trim($validated['name']);
        $medicineCategory->update(['name' => $newName]);

        if ($oldName !== $newName) {
            Medicine::where('category', $oldName)->update(['category' => $newName]);
        }

        return redirect()->route('nurse.inventory')->with('success', "Category renamed from \"{$oldName}\" to \"{$newName}\".");
    }

    /**
     * Delete a Medicine Category (blocked if still assigned to existing medicines).
     */
    public function destroyCategory(MedicineCategory $medicineCategory)
    {
        $inUse = Medicine::where('category', $medicineCategory->name)->count();
        if ($inUse > 0) {
            return redirect()->route('nurse.inventory')
                ->with('error', "Cannot delete \"{$medicineCategory->name}\" because {$inUse} medicine(s) currently use it.");
        }

        $name = $medicineCategory->name;
        $medicineCategory->delete();

        return redirect()->route('nurse.inventory')->with('success', "Category \"{$name}\" deleted.");
    }

    /**
     * Remove the specified medicine.
     */
    public function destroy(Medicine $medicine)
    {
        $medicine->delete();

        return redirect()->route('nurse.inventory')->with('success', 'Medicine deleted successfully.');
    }
}

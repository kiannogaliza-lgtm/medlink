<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineRequest;
use App\Models\User;
use Illuminate\Http\Request;

class NurseDashboardController extends Controller
{
    /**
     * Show the nurse dashboard with stats, charts, and pending requests.
     */
    public function index()
    {
        app(\App\Services\InactiveAccountService::class)->deactivateInactiveAccounts();

        $pendingRequests = MedicineRequest::with('user')
            ->where('status', 'Pending')
            ->latest()
            ->get();

        $pendingCount = $pendingRequests->count();

        // Low stock items (stock <= reorder_level and stock > 0)
        $lowStockCount = Medicine::whereColumn('stock', '<=', 'reorder_level')
            ->where('stock', '>', 0)
            ->count();

        // Critical stock (stock = 0)
        $criticalCount = Medicine::where('stock', '<=', 0)->count();

        $totalLowStock = $lowStockCount + $criticalCount;

        // Expired medicines (total expired non-disposed stock units from batches)
        $expiredCount = \Illuminate\Support\Facades\Schema::hasTable('medicine_batches')
            ? (int) \App\Models\MedicineBatch::expired()->sum('quantity')
            : (int) Medicine::whereNotNull('expiration_date')
                ->where('expiration_date', '<=', \Carbon\Carbon::today())
                ->sum('stock');

        // Medicine data for bar chart
        $medicines = Medicine::orderBy('stock', 'desc')->limit(6)->get();

        // Request distribution for pie chart (real transaction counts)
        $medicinePickupCount = MedicineRequest::where(function ($q) {
            $q->where('delivery_method', 'pickup')->orWhereNull('delivery_method');
        })->count();
        $medicineDeliveryCount = MedicineRequest::where('delivery_method', 'delivery')->count();
        $medicineRequestCount = $medicinePickupCount + $medicineDeliveryCount;
        $homeServiceCount = \App\Models\HomeServiceRequest::count();
        $totalRequests = $medicineRequestCount + $homeServiceCount;

        // Patients verified today
        $verifiedTodayCount = \App\Models\User::registered()->where('role', 'resident')
            ->where('status', 'active')
            ->whereDate('updated_at', \Carbon\Carbon::today())
            ->count();

        // Scheduled Appointments (Upcoming)
        $scheduledAppointmentsCount = \App\Models\Schedule::where('scheduled_date', '>=', \Carbon\Carbon::today())
            ->whereIn('status', ['Confirmed', 'Pending'])
            ->count();

        return view('dashboards.nurse', compact(
            'pendingRequests',
            'pendingCount',
            'totalLowStock',
            'medicines',
            'totalRequests',
            'medicineRequestCount',
            'medicinePickupCount',
            'medicineDeliveryCount',
            'homeServiceCount',
            'verifiedTodayCount',
            'scheduledAppointmentsCount',
            'expiredCount'
        ));
    }

    /**
     * Show the medicine inventory management page (Active Batches, Expired Medicines, Disposal Log, Parameters).
     */
    public function inventory(Request $request)
    {
        $activeTab = $request->query('tab', 'active');
        if (!in_array($activeTab, ['active', 'expired', 'disposal', 'purchase-requests', 'parameters'], true)) {
            $activeTab = 'active';
        }

        // Sync any medicine whose earliest batch has crossed into expired so active stock stays accurate
        if (\Illuminate\Support\Facades\Schema::hasTable('medicine_batches')) {
            $staleMedicineIds = \App\Models\MedicineBatch::expired()
                ->pluck('medicine_id')
                ->unique();
            if ($staleMedicineIds->isNotEmpty()) {
                Medicine::whereIn('id', $staleMedicineIds)->each(fn (Medicine $m) => $m->syncStockFromBatches());
            }
        }

        $query = Medicine::with(['activeBatches', 'expiredBatches']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('dosage', 'like', '%' . $search . '%');
            });
        }

        // Category filter
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // Status filter
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'In Stock') {
                $query->whereColumn('stock', '>', 'reorder_level');
            } elseif ($request->status === 'Low Stock') {
                $query->whereColumn('stock', '<=', 'reorder_level')->where('stock', '>', 0);
            } elseif ($request->status === 'Critical') {
                $query->where('stock', '<=', 0);
            } elseif ($request->status === 'Expired') {
                $query->whereHas('expiredBatches');
            }
        }

        // Sort (alphabetical A-Z by name by default)
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');
        $allowedSorts = ['name', 'dosage', 'category', 'stock', 'unit', 'expiration_date'];

        if (in_array($sort, $allowedSorts)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->orderBy('name', 'asc');
        }

        $medicines = $query->paginate(10)->withQueryString();

        // Summary counts (stock quantities from non-expired active stock & expired batches)
        $inStockCount = (int) Medicine::whereColumn('stock', '>', 'reorder_level')->sum('stock');
        $lowStockCount = (int) Medicine::whereColumn('stock', '<=', 'reorder_level')->where('stock', '>', 0)->sum('stock');
        $criticalCount = Medicine::where('stock', '<=', 0)->count();
        $expiredCount = \Illuminate\Support\Facades\Schema::hasTable('medicine_batches')
            ? (int) \App\Models\MedicineBatch::expired()->sum('quantity')
            : (int) Medicine::whereNotNull('expiration_date')->where('expiration_date', '<=', \Carbon\Carbon::today())->sum('stock');
        $expiredBatchCount = \Illuminate\Support\Facades\Schema::hasTable('medicine_batches')
            ? \App\Models\MedicineBatch::expired()->count()
            : 0;
        $totalItems = $inStockCount + $lowStockCount + $expiredCount;
        $totalVarieties = Medicine::count();

        // Expired batches (automatically moved here once expiration_date <= today)
        $expiredBatches = \Illuminate\Support\Facades\Schema::hasTable('medicine_batches')
            ? \App\Models\MedicineBatch::with('medicine')
                ->expired()
                ->join('medicines', 'medicines.id', '=', 'medicine_batches.medicine_id')
                ->orderBy('medicines.name', 'asc')
                ->orderBy('medicine_batches.expiration_date', 'asc')
                ->select('medicine_batches.*')
                ->get()
            : collect();

        // Disposed batches (Disposal Log)
        $disposedBatches = \Illuminate\Support\Facades\Schema::hasTable('medicine_batches')
            ? \App\Models\MedicineBatch::with('medicine')
                ->disposed()
                ->orderBy('disposed_at', 'desc')
                ->get()
            : collect();

        $parameters = \App\Models\SystemSetting::inventoryParameters();
        $disposalMethods = \App\Models\MedicineBatch::DISPOSAL_METHODS;

        // Low & Critical Stock medicines (for 1-click Purchase Request creation)
        $criticalAndLowMedicines = Medicine::where(function ($q) {
            $q->where('stock', '<=', 0)
              ->orWhereColumn('stock', '<=', 'reorder_level');
        })->orderBy('stock', 'asc')->orderBy('name', 'asc')->get();

        $allMedicinesForPr = Medicine::orderBy('name', 'asc')->get(['id', 'name', 'unit', 'stock', 'reorder_level']);

        $purchaseRequests = \Illuminate\Support\Facades\Schema::hasTable('purchase_requests')
            ? \App\Models\PurchaseRequest::with('medicine')->orderBy('created_at', 'desc')->get()
            : collect();

        $openPrCount = $purchaseRequests->whereIn('status', ['Pending', 'Approved', 'Ordered'])->count();

        $medicineCategories = \Illuminate\Support\Facades\Schema::hasTable('medicine_categories')
            ? \App\Models\MedicineCategory::orderBy('name', 'asc')->get()
            : collect();

        return view('dashboards.nurse-inventory', compact(
            'medicines',
            'inStockCount',
            'lowStockCount',
            'criticalCount',
            'expiredCount',
            'expiredBatchCount',
            'totalItems',
            'totalVarieties',
            'activeTab',
            'expiredBatches',
            'disposedBatches',
            'parameters',
            'disposalMethods',
            'criticalAndLowMedicines',
            'allMedicinesForPr',
            'purchaseRequests',
            'openPrCount',
            'medicineCategories'
        ));
    }

    /**
     * Show the Returned & Damaged Medicines ledger for Nurse.
     */
    public function returnedMedicines(Request $request)
    {
        $restockedReasons = [
            'Dosage adjusted during consultation',
            'Dosage adjusted by nurse during consultation',
            'Patient declined / partially returned',
        ];
        $restockedLower = array_map('strtolower', $restockedReasons);

        $query = \App\Models\MedicineReturn::with(['user', 'medicineRequest', 'medicine', 'recorder'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('medicine_name', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('phone_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('medicineRequest', function ($mq) use ($search) {
                      $mq->where('request_id', 'like', "%{$search}%")
                         ->orWhere('receipt_number', 'like', "%{$search}%");
                  });
            });
        }

        $disposition = $request->query('disposition', 'all');
        if ($disposition === 'restocked') {
            $query->whereRaw('LOWER(TRIM(reason)) IN (?, ?, ?)', $restockedLower);
        } elseif ($disposition === 'damaged') {
            $query->whereRaw('LOWER(TRIM(reason)) NOT IN (?, ?, ?)', $restockedLower);
        }

        $returns = $query->paginate(15)->withQueryString();

        $allReturns = \App\Models\MedicineReturn::get(['quantity_returned', 'reason']);
        $totalReturnedUnits = (int) $allReturns->sum('quantity_returned');
        $totalRecords = $allReturns->count();
        $restockedUnits = (int) $allReturns
            ->filter(fn ($r) => in_array(strtolower(trim((string) $r->reason)), $restockedLower, true))
            ->sum('quantity_returned');
        $damagedUnits = max(0, $totalReturnedUnits - $restockedUnits);

        return view('dashboards.nurse-returned-medicines', compact(
            'returns',
            'totalReturnedUnits',
            'restockedUnits',
            'damagedUnits',
            'totalRecords',
            'disposition'
        ));
    }

    /**
     * Full Notifications Center for Nurse — aggregates all operational alerts & personal notifications.
     */
    public function notifications(Request $request)
    {
        $user = auth()->user();
        $readAt = $user?->notifications_read_at;
        $filter = $request->query('filter', 'all');

        $items = collect();

        // 1. Medicine Requests (Pending & Recent)
        $medRequests = MedicineRequest::with(['user', 'medicine'])
            ->orderBy('updated_at', 'desc')
            ->take(25)
            ->get();
        foreach ($medRequests as $req) {
            $ts = $req->updated_at ?? $req->created_at ?? now();
            $isUnread = $req->status === 'Pending' && (!$readAt || $ts->gt($readAt));
            $patientName = $req->user ? trim($req->user->first_name . ' ' . $req->user->last_name) : 'Resident';
            $medName = $req->medicine->name ?? $req->item_service ?? 'Medicine';
            $items->push([
                'category'  => 'medicine',
                'title'     => "Medicine Request: {$medName}",
                'message'   => "{$patientName} requested {$medName} (Qty: " . ($req->quantity ?? 1) . ") — Status: {$req->status}.",
                'badge'     => $req->status,
                'icon'      => 'medication',
                'color'     => $req->status === 'Pending' ? 'red' : ($req->status === 'Approved' || $req->status === 'Completed' ? 'emerald' : 'blue'),
                'url'       => route('nurse.medicine-requests'),
                'time'      => $ts,
                'timestamp' => $ts->timestamp,
                'is_unread' => $isUnread,
            ]);
        }

        // 2. Pending Patient Verifications
        $pendingPatients = User::where('role', 'resident')
            ->where('status', 'pending')
            ->where('registration_unverified', false)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();
        foreach ($pendingPatients as $pat) {
            $ts = $pat->created_at ?? now();
            $isUnread = !$readAt || $ts->gt($readAt);
            $items->push([
                'category'  => 'patients',
                'title'     => 'New Resident Verification Needed',
                'message'   => trim($pat->first_name . ' ' . $pat->last_name) . ' (' . ($pat->phone_number ?? 'No phone') . ') registered and is awaiting account approval.',
                'badge'     => 'Pending',
                'icon'      => 'how_to_reg',
                'color'     => 'amber',
                'url'       => route('nurse.patient-verification'),
                'time'      => $ts,
                'timestamp' => $ts->timestamp,
                'is_unread' => $isUnread,
            ]);
        }

        // 3. Home Service Requests
        $homeServices = \App\Models\HomeServiceRequest::with('user')
            ->orderBy('updated_at', 'desc')
            ->take(20)
            ->get();
        foreach ($homeServices as $hs) {
            $ts = $hs->updated_at ?? $hs->created_at ?? now();
            $isUnread = $hs->status === 'Pending' && (!$readAt || $ts->gt($readAt));
            $patientName = $hs->user ? trim($hs->user->first_name . ' ' . $hs->user->last_name) : ($hs->patient_name ?? 'Resident');
            $items->push([
                'category'  => 'home_services',
                'title'     => 'Home Service: ' . ($hs->service_type ?? 'Home Visit'),
                'message'   => "{$patientName} — Status: {$hs->status}" . ($hs->preferred_date ? ' (' . $hs->preferred_date->format('M d, Y') . ')' : '') . '.',
                'badge'     => $hs->status,
                'icon'      => 'home',
                'color'     => $hs->status === 'Pending' ? 'amber' : 'emerald',
                'url'       => route('nurse.home-services'),
                'time'      => $ts,
                'timestamp' => $ts->timestamp,
                'is_unread' => $isUnread,
            ]);
        }

        // 4. Schedules
        $schedules = \App\Models\Schedule::orderBy('updated_at', 'desc')->take(15)->get();
        foreach ($schedules as $sch) {
            $ts = $sch->updated_at ?? $sch->created_at ?? now();
            $isUnread = $sch->status === 'Pending' && (!$readAt || $ts->gt($readAt));
            $items->push([
                'category'  => 'schedules',
                'title'     => 'Schedule: ' . ($sch->service ?? $sch->type ?? 'Appointment'),
                'message'   => ($sch->patient_name ?? 'Resident') . ' — ' . ($sch->scheduled_date ? $sch->scheduled_date->format('M d, Y') : '') . " ({$sch->status}).",
                'badge'     => $sch->status,
                'icon'      => 'calendar_month',
                'color'     => $sch->status === 'Pending' ? 'blue' : 'emerald',
                'url'       => route('nurse.scheduling'),
                'time'      => $ts,
                'timestamp' => $ts->timestamp,
                'is_unread' => $isUnread,
            ]);
        }

        // 5. Inventory & Batch Expiration Alerts (Expired Batches, Expiring Soon Batches, Critical / Low Stock)
        if (\Illuminate\Support\Facades\Schema::hasTable('medicine_batches')) {
            $soonDays = \App\Models\SystemSetting::getInt('expiring_soon_days', 90);
            $today = \Carbon\Carbon::today();
            $soonCutoff = $today->copy()->addDays($soonDays);

            // 5a. Expired Batches (auto-segregated; need Nurse verification & disposal)
            $expiredBatchAlerts = \App\Models\MedicineBatch::with('medicine')
                ->expired()
                ->orderBy('expiration_date', 'asc')
                ->get();
            foreach ($expiredBatchAlerts as $batch) {
                $medName = $batch->medicine->name ?? 'Unknown Medicine';
                $unit = $batch->medicine->unit ?? 'units';
                $batchNum = $batch->batch_number ?: ('Batch #' . $batch->id);
                $expStr = $batch->expiration_date ? $batch->expiration_date->format('M d, Y') : 'N/A';
                $ts = $batch->updated_at ?? $batch->created_at ?? now();
                $items->push([
                    'category'  => 'inventory',
                    'title'     => "Expired Batch: {$medName} ({$batchNum})",
                    'message'   => "Batch {$batchNum} ({$batch->quantity} {$unit}) expired on {$expStr} and was automatically moved to Expired Medicines for verification and disposal.",
                    'badge'     => 'Expired Batch',
                    'icon'      => 'event_busy',
                    'color'     => 'red',
                    'url'       => route('nurse.inventory', ['tab' => 'expired']),
                    'time'      => $ts,
                    'timestamp' => $ts->timestamp,
                    'is_unread' => !$readAt || $ts->gt($readAt),
                ]);
            }

            // 5b. Expiring Soon Batches (within Nurse's configured expiring_soon_days parameter)
            $expiringSoonBatches = \App\Models\MedicineBatch::with('medicine')
                ->active()
                ->whereNotNull('medicine_batches.expiration_date')
                ->whereDate('medicine_batches.expiration_date', '<=', $soonCutoff->toDateString())
                ->orderBy('medicine_batches.expiration_date', 'asc')
                ->get();
            foreach ($expiringSoonBatches as $batch) {
                $medName = $batch->medicine->name ?? 'Unknown Medicine';
                $unit = $batch->medicine->unit ?? 'units';
                $batchNum = $batch->batch_number ?: ('Batch #' . $batch->id);
                $expStr = $batch->expiration_date ? $batch->expiration_date->format('M d, Y') : 'N/A';
                $daysLeft = $batch->expiration_date ? max(1, (int) $today->diffInDays($batch->expiration_date, false)) : 0;
                $ts = $batch->updated_at ?? $batch->created_at ?? now();
                $items->push([
                    'category'  => 'inventory',
                    'title'     => "Expiring Soon: {$medName} ({$batchNum})",
                    'message'   => "Batch {$batchNum} ({$batch->quantity} {$unit}) expires in {$daysLeft} day(s) on {$expStr}. Verify stock and prioritize FEFO dispensing.",
                    'badge'     => "Expiring in {$daysLeft}d",
                    'icon'      => 'schedule',
                    'color'     => 'amber',
                    'url'       => route('nurse.inventory', ['tab' => 'active']),
                    'time'      => $ts,
                    'timestamp' => $ts->timestamp,
                    'is_unread' => !$readAt || $ts->gt($readAt),
                ]);
            }
        }

        // 5c. Critical & Low Stock Alerts (links straight to Purchase Requests tab)
        $medicines = Medicine::orderBy('name', 'asc')->get();
        foreach ($medicines as $med) {
            if ($med->status === 'Critical' || $med->status === 'Low Stock') {
                $ts = $med->updated_at ?? now();
                $items->push([
                    'category'  => 'inventory',
                    'title'     => "{$med->status} Alert: {$med->name}",
                    'message'   => "{$med->name} is currently {$med->status} ({$med->stock} " . ($med->unit ?? 'units') . " remaining; reorder level: {$med->reorder_level}). Click to create a Purchase Request.",
                    'badge'     => $med->status,
                    'icon'      => 'shopping_cart_checkout',
                    'color'     => $med->status === 'Critical' ? 'red' : 'amber',
                    'url'       => route('nurse.inventory', ['tab' => 'purchase-requests']),
                    'time'      => $ts,
                    'timestamp' => $ts->timestamp,
                    'is_unread' => !$readAt || $ts->gt($readAt),
                ]);
            }
        }

        // 6. Important Account History Events (Inactivity Warnings, Deactivated, Deleted, Password Reset)
        $accountEvents = \App\Models\AccountLog::whereIn('action', ['Inactivity Warning Sent', 'Account Deactivated', 'Account Deleted', 'Account Reactivated', 'Password Reset'])
            ->orderBy('logged_at', 'desc')
            ->take(15)
            ->get();
        foreach ($accountEvents as $log) {
            $ts = $log->logged_at ?? $log->created_at ?? now();
            $isUnread = !$readAt || $ts->gt($readAt);
            $items->push([
                'category'  => 'accounts',
                'title'     => "{$log->action}: {$log->user_name}",
                'message'   => $log->details ?: "{$log->user_name} ({$log->user_role}) — {$log->action}.",
                'badge'     => $log->action,
                'icon'      => $log->action === 'Account Deleted' ? 'delete_forever' : ($log->action === 'Account Deactivated' ? 'person_off' : 'manage_accounts'),
                'color'     => $log->action === 'Account Deleted' ? 'red' : ($log->action === 'Account Deactivated' ? 'amber' : 'purple'),
                'url'       => route('nurse.account-history'),
                'time'      => $ts,
                'timestamp' => $ts->timestamp,
                'is_unread' => $isUnread,
            ]);
        }

        // 7. Personal AppNotifications for this Nurse
        if ($user) {
            $personalNotifs = \App\Models\AppNotification::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->take(20)
                ->get();
            foreach ($personalNotifs as $pn) {
                $ts = $pn->created_at ?? now();
                $items->push([
                    'category'  => 'system',
                    'title'     => $pn->title,
                    'message'   => $pn->message,
                    'badge'     => $pn->is_read ? 'Read' : 'New',
                    'icon'      => 'notifications_active',
                    'color'     => $pn->type === 'success' ? 'emerald' : ($pn->type === 'error' ? 'red' : 'blue'),
                    'url'       => route('dashboard'),
                    'time'      => $ts,
                    'timestamp' => $ts->timestamp,
                    'is_unread' => !$pn->is_read,
                ]);
            }
        }

        $allNotifications = $items->sortByDesc('timestamp')->values();

        $counts = [
            'all'           => $allNotifications->count(),
            'unread'        => $allNotifications->where('is_unread', true)->count(),
            'medicine'      => $allNotifications->where('category', 'medicine')->count(),
            'patients'      => $allNotifications->where('category', 'patients')->count(),
            'home_services' => $allNotifications->where('category', 'home_services')->count(),
            'schedules'     => $allNotifications->where('category', 'schedules')->count(),
            'inventory'     => $allNotifications->where('category', 'inventory')->count(),
            'accounts'      => $allNotifications->where('category', 'accounts')->count(),
        ];

        $filteredNotifications = match ($filter) {
            'unread'        => $allNotifications->where('is_unread', true)->values(),
            'medicine', 'patients', 'home_services', 'schedules', 'inventory', 'accounts', 'system'
                            => $allNotifications->where('category', $filter)->values(),
            default         => $allNotifications,
        };

        return view('dashboards.nurse-notifications', compact(
            'filteredNotifications',
            'counts',
            'filter'
        ));
    }

    /**
     * Mark all notifications as read for Nurse
     */
    public function markNotificationsRead(Request $request)
    {
        $user = auth()->user();
        if ($user) {
            \App\Models\AppNotification::where('user_id', $user->id)->update(['is_read' => true]);
            $user->update(['notifications_read_at' => now()]);
        }
        return response()->json(['success' => true]);
    }

    /**
     * Show the Nurse Staff Profile page.
     */
    public function profile()
    {
        $user = auth()->user();

        $staffStats = [
            'verified_residents'   => User::registered()->where('role', 'resident')->where('status', 'active')->count(),
            'consultations_logged' => \App\Models\Consultation::count(),
            'medicine_processed'   => MedicineRequest::whereIn('status', ['Approved', 'Completed'])->count(),
            'home_services_done'   => \App\Models\HomeServiceRequest::where('status', 'Completed')->count(),
        ];

        return view('dashboards.nurse-profile', compact('user', 'staffStats'));
    }

    /**
     * Update Nurse Staff Profile information and photo.
     */
    public function updateProfile(Request $request, \App\Services\OtpService $otpService)
    {
        $user = auth()->user();

        $typedFormat = \App\Support\PhoneNumber::detectFormat($request->input('phone_number'));
        \App\Support\PhoneNumber::mergeNormalized($request, ['phone_number']);

        $validated = $request->validate([
            'first_name'    => ['required', 'string', 'max:255'],
            'last_name'     => ['required', 'string', 'max:255'],
            'phone_number'  => [
                'required',
                new \App\Rules\PhilippineMobile,
                \Illuminate\Validation\Rule::unique('users', 'phone_number')
                    ->ignore($user->id)
                    ->where(fn ($q) => $q->where('registration_unverified', false)),
            ],
            'gender'        => ['nullable', 'string', 'in:Male,Female,Other'],
            'gender_other'  => ['nullable', 'string', 'in:Transgender,Transgender Male,Transgender Female,Non-binary,Prefer not to say'],
            'address'       => ['nullable', 'string', 'max:500'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ]);

        if (($validated['gender'] ?? null) === 'Other' && !empty($validated['gender_other'])) {
            $validated['gender'] = $validated['gender_other'];
        }
        unset($validated['gender_other']);

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->profile_photo)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->profile_photo);
            }
            $validated['profile_photo'] = $request->file('profile_photo')->store('profile_photos', 'public');
        } else {
            unset($validated['profile_photo']);
        }

        $newPhone = $validated['phone_number'];
        $phoneChanged = $newPhone !== $user->phone_number;

        if (!$phoneChanged) {
            $user->update($validated);

            return redirect()->route('nurse.profile')->with('success', 'Staff profile updated successfully.');
        }

        // Save all other profile fields immediately; keep old phone_number until OTP verified
        unset($validated['phone_number']);
        $user->update($validated);

        $lockoutSeconds = $otpService->lockoutRemaining($newPhone, 'phone_change');
        if ($lockoutSeconds !== null) {
            return redirect()->route('nurse.profile')
                ->withErrors(['phone_number' => $otpService->errorMessage(['error' => 'locked', 'retry_after' => $lockoutSeconds])]);
        }

        $user->update(['pending_phone_number' => $newPhone]);
        $otpResult = $otpService->issue($newPhone, 'phone_change', $user);

        if (!$otpResult['ok'] && ($otpResult['error'] ?? null) !== 'cooldown') {
            return redirect()->route('nurse.profile')
                ->withErrors(['phone_number' => $otpService->errorMessage($otpResult)]);
        }

        $request->session()->put('phone_change_format', $typedFormat);
        $masked = \App\Support\PhoneNumber::mask($newPhone, $typedFormat);
        $resendIn = ($otpResult['error'] ?? null) === 'cooldown'
            ? (int) ($otpResult['retry_after'] ?? 60)
            : (int) config('otp.resend_cooldown_seconds', 60);

        return redirect()->route('nurse.profile')
            ->with('success', "Profile saved. Enter the code sent to {$masked} to confirm your new number.")
            ->with('phone_change_otp_required', true)
            ->with('phone_change_masked', $masked)
            ->with('phone_change_resend_in', $resendIn);
    }

    /**
     * Update Nurse Staff account password.
     */
    public function updatePassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($request->new_password),
        ]);

        return redirect()->route('nurse.profile')->with('success', 'Password updated successfully.');
    }
}

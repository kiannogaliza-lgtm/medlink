@extends('layouts.nurse')

@section('title', 'Medicine Inventory')
@section('page-title', 'Medicine Inventory')

@section('content')
    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 p-5 border-l-4 border-l-green-500">
            <p class="text-xs font-semibold text-green-600 uppercase tracking-wider mb-1">In Stock</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($inStockCount) }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Total available stock</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 border-l-4 border-l-amber-500">
            <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider mb-1">Low Stock</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($lowStockCount) }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Low stock units</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 border-l-4 border-l-red-500">
            <p class="text-xs font-semibold text-red-600 uppercase tracking-wider mb-1">Critical Stock</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($criticalCount) }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Out-of-stock items</p>
        </div>
        <a href="{{ route('nurse.inventory', ['tab' => 'expired']) }}" class="bg-white rounded-xl border border-gray-200 p-5 border-l-4 border-l-rose-500 hover:shadow-md transition-all block">
            <p class="text-xs font-semibold text-rose-600 uppercase tracking-wider mb-1">Expired</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($expiredCount ?? 0) }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Total expired stock ({{ $expiredBatchCount ?? 0 }} batch{{ ($expiredBatchCount ?? 0) == 1 ? '' : 'es' }})</p>
        </a>
        <div class="bg-white rounded-xl border border-gray-200 p-5 border-l-4 border-l-blue-500">
            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wider mb-1">Total Stock</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($totalItems) }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">All stock ({{ $totalVarieties ?? 0 }} varieties)</p>
        </div>
    </div>

    {{-- Inventory Navigation Tabs --}}
    <div class="flex flex-wrap items-center gap-2 mb-5">
        <a href="{{ route('nurse.inventory', ['tab' => 'active']) }}"
           class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all {{ ($activeTab ?? 'active') === 'active' ? 'bg-[#0c2d48] text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
            <span class="material-icons-outlined" style="font-size:18px;">inventory_2</span>
            <span>Active Inventory</span>
        </a>
        <a href="{{ route('nurse.inventory', ['tab' => 'expired']) }}"
           class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all {{ ($activeTab ?? 'active') === 'expired' ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-rose-50 hover:text-rose-700' }}">
            <span class="material-icons-outlined" style="font-size:18px;">event_busy</span>
            <span>Expired Medicines</span>
            @if(($expiredBatchCount ?? 0) > 0)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ ($activeTab ?? 'active') === 'expired' ? 'bg-white text-rose-700' : 'bg-rose-100 text-rose-700' }}">
                    {{ $expiredBatchCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('nurse.inventory', ['tab' => 'disposal']) }}"
           class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all {{ ($activeTab ?? 'active') === 'disposal' ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
            <span class="material-icons-outlined" style="font-size:18px;">delete_sweep</span>
            <span>Disposal Log</span>
            @if(($disposedBatches ?? collect())->count() > 0)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($activeTab ?? 'active') === 'disposal' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $disposedBatches->count() }}
                </span>
            @endif
        </a>
        <a href="{{ route('nurse.inventory', ['tab' => 'purchase-requests']) }}"
           class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all {{ ($activeTab ?? 'active') === 'purchase-requests' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-amber-50 hover:text-amber-800' }}">
            <span class="material-icons-outlined" style="font-size:18px;">shopping_cart_checkout</span>
            <span>Purchase Requests</span>
            @if(($openPrCount ?? 0) > 0 || ($criticalAndLowMedicines ?? collect())->count() > 0)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ ($activeTab ?? 'active') === 'purchase-requests' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ ($openPrCount ?? 0) > 0 ? $openPrCount : $criticalAndLowMedicines->count() }}
                </span>
            @endif
        </a>
        <a href="{{ route('nurse.inventory', ['tab' => 'parameters']) }}"
           class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 transition-all {{ ($activeTab ?? 'active') === 'parameters' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-blue-50 hover:text-blue-700' }}">
            <span class="material-icons-outlined" style="font-size:18px;">tune</span>
            <span>Parameters</span>
        </a>
    </div>

    @if(($activeTab ?? 'active') === 'active')
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <span class="material-icons-outlined text-blue-500" style="font-size:22px;">inventory_2</span>
                Medicine Inventory Management
            </h2>
            <button onclick="openAddModal()" id="btn-add-medicine" class="w-full sm:w-auto flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all shadow-sm hover:shadow-md">
                <span class="material-icons-outlined" style="font-size:18px;">add</span>
                Add Medicine
            </button>
        </div>

        {{-- Search & Filters --}}
        <div class="flex flex-wrap items-center gap-3 sm:gap-4 mb-6">
            <form method="GET" action="{{ route('nurse.inventory') }}" class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 sm:gap-4 w-full" id="filter-form">
                <div class="relative flex-1 sm:min-w-[220px]">
                    <span class="material-icons-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" style="font-size:18px;">search</span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search medicines..."
                        class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all">
                </div>
                <select name="category" id="filter-category" onchange="document.getElementById('filter-form').submit()"
                    class="w-full sm:w-auto px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer">
                    <option value="all" {{ request('category') == 'all' || !request('category') ? 'selected' : '' }}>All Categories</option>
                    @foreach(\App\Http\Controllers\MedicineController::categories() as $cat)
                        <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <button type="button" onclick="openCategoryModal()"
                    class="w-full sm:w-auto px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-lg text-xs font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer" title="Add, rename, or delete medicine categories">
                    <span class="material-icons-outlined" style="font-size:16px;">category</span>
                    <span>Manage Categories</span>
                </button>
                <select name="status" onchange="document.getElementById('filter-form').submit()"
                    class="w-full sm:w-auto px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer">
                    <option value="all" {{ request('status') == 'all' || !request('status') ? 'selected' : '' }}>All Status</option>
                    <option value="In Stock" {{ request('status') == 'In Stock' ? 'selected' : '' }}>In Stock</option>
                    <option value="Low Stock" {{ request('status') == 'Low Stock' ? 'selected' : '' }}>Low Stock</option>
                    <option value="Critical" {{ request('status') == 'Critical' ? 'selected' : '' }}>Critical</option>
                    <option value="Expired" {{ request('status') == 'Expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b-2 border-gray-100">
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Medicine Name</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Category</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Stock</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Unit</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Dosage</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Age Limit</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Reorder Level</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Request Limit</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Active Batches (FEFO)</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Status</th>
                        <th class="text-left py-3 px-4 font-bold text-blue-700 text-xs uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $soonDays = (int) ($parameters['expiring_soon_days'] ?? 90);
                    @endphp
                    @forelse($medicines as $medicine)
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors">
                            <td class="py-3.5 px-4 font-semibold text-blue-600">
                                {{ $medicine->name }}
                                @if($medicine->expiredBatches && $medicine->expiredBatches->count() > 0)
                                    <div class="mt-1">
                                        <a href="{{ route('nurse.inventory', ['tab' => 'expired']) }}" class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100">
                                            <span class="material-icons-outlined" style="font-size:12px;">warning</span>
                                            {{ $medicine->expiredBatches->sum('quantity') }} expired in Expired Tab
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-blue-500">{{ $medicine->category }}</td>
                            <td class="py-3.5 px-4 font-semibold text-gray-800">{{ number_format($medicine->stock) }}</td>
                            <td class="py-3.5 px-4 text-gray-500">{{ $medicine->unit }}</td>
                            <td class="py-3.5 px-4 text-gray-600 text-xs font-medium">
                                @if($medicine->dosage)
                                    <span>{{ $medicine->dosage }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs">
                                @if($medicine->min_age !== null || $medicine->max_age !== null)
                                    <span class="text-purple-700 font-semibold">{{ $medicine->age_limit_label }}</span>
                                @else
                                    <span class="text-gray-400">All ages</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-gray-500">{{ $medicine->reorder_level }}</td>
                            <td class="py-3.5 px-4 font-semibold text-emerald-700 text-xs">
                                Max {{ $medicine->request_limit ?? 5 }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($medicine->activeBatches && $medicine->activeBatches->count() > 0)
                                    <div class="space-y-1.5">
                                        @foreach($medicine->activeBatches as $b)
                                            @php
                                                $bExp = $b->expiration_date;
                                                $bSoon = $bExp && $bExp->lte(now()->addDays($soonDays));
                                            @endphp
                                            <div class="flex items-center justify-between gap-2 px-2 py-1 rounded-lg border text-[11px] {{ $bSoon ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-gray-200 text-gray-700' }}">
                                                <div>
                                                    <span class="font-bold">{{ $b->batch_number ?: 'Batch #' . $b->id }}</span>
                                                    <span class="font-semibold">({{ $b->quantity }})</span>
                                                    <div class="text-[10px] {{ $bSoon ? 'text-amber-700 font-semibold' : 'text-gray-500' }}">
                                                        Exp: {{ $bExp ? $bExp->format('Y-m-d') : 'N/A' }}
                                                        @if($bSoon) · Expiring Soon @endif
                                                    </div>
                                                </div>
                                                <button type="button"
                                                    onclick="openEditBatchModal({{ $b->id }}, '{{ addslashes($medicine->name) }}', '{{ addslashes($b->batch_number ?? '') }}', {{ $b->quantity }}, '{{ $b->release_date ? $b->release_date->format('Y-m-d') : '' }}', '{{ $b->expiration_date ? $b->expiration_date->format('Y-m-d') : '' }}', 'active')"
                                                    class="text-blue-600 hover:text-blue-800 p-0.5" title="Edit this batch">
                                                    <span class="material-icons-outlined" style="font-size:14px;">edit</span>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-400 text-xs">No active batch</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold">
                                @if($medicine->stock <= 0)
                                    <span class="text-red-600">Out of Active Stock</span>
                                @elseif($medicine->status === 'In Stock')
                                    <span class="text-emerald-600">In Stock</span>
                                @elseif($medicine->status === 'Low Stock')
                                    <span class="text-amber-600">Low Stock</span>
                                @else
                                    <span class="text-red-600">Critical</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="openRestockModal({{ $medicine->id }}, '{{ addslashes($medicine->name) }}', '{{ $medicine->unit }}')"
                                        class="px-2.5 h-8 rounded-md bg-emerald-50 hover:bg-emerald-100 flex items-center gap-1 text-emerald-700 text-xs font-bold transition-colors whitespace-nowrap" title="Reorder / Add New Batch">
                                        <span class="material-icons-outlined" style="font-size:15px;">add_box</span>
                                        <span>Reorder</span>
                                    </button>
                                    <button type="button" onclick="openEditModal({{ $medicine->id }}, '{{ addslashes($medicine->name) }}', '{{ addslashes($medicine->category) }}', {{ $medicine->stock }}, '{{ $medicine->unit }}', {{ $medicine->reorder_level }}, '{{ $medicine->release_date }}', '{{ $medicine->expiration_date }}', {{ $medicine->request_limit ?? 5 }}, '{{ addslashes($medicine->dosage ?? '') }}', {{ $medicine->dosage_times_per_day ?? 'null' }}, {{ $medicine->dosage_days ?? 'null' }}, {{ $medicine->min_age ?? 'null' }}, {{ $medicine->max_age ?? 'null' }})"
                                        class="w-8 h-8 rounded-md bg-blue-50 hover:bg-blue-100 flex items-center justify-center text-blue-600 transition-colors" title="Edit Medicine Info">
                                        <span class="material-icons-outlined" style="font-size:17px;">edit</span>
                                    </button>
                                    <button type="button" onclick="openDeleteModal({{ $medicine->id }}, '{{ addslashes($medicine->name) }}')"
                                        class="w-8 h-8 rounded-md bg-red-50 hover:bg-red-100 flex items-center justify-center text-red-500 transition-colors" title="Delete Medicine">
                                        <span class="material-icons-outlined" style="font-size:17px;">delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-12 text-gray-400">
                                <span class="material-icons-outlined mb-2" style="font-size:48px;">medication</span>
                                <p class="font-medium">No medicines found</p>
                                <p class="text-sm mt-1">Add your first medicine to get started.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($medicines->hasPages())
            <div class="mt-4 pt-4 border-t border-gray-100">
                {{ $medicines->links() }}
            </div>
        @endif
    </div>
    @elseif(($activeTab ?? 'active') === 'expired')
    {{-- EXPIRED MEDICINES TAB --}}
    <div class="bg-white rounded-xl border border-rose-200 p-4 sm:p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h2 class="text-base font-bold text-rose-700 flex items-center gap-2">
                    <span class="material-icons-outlined" style="font-size:22px;">event_busy</span>
                    Expired Medicine Batches (Automatically Segregated)
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Expired batches are automatically removed from dispendable stock so residents can never receive them. Dispose and log how/where they were discarded.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b-2 border-rose-100 bg-rose-50/40">
                        <th class="text-left py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Medicine Name</th>
                        <th class="text-left py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Category</th>
                        <th class="text-left py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Batch #</th>
                        <th class="text-left py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Expired Qty</th>
                        <th class="text-left py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Release Date</th>
                        <th class="text-left py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Expiration Date</th>
                        <th class="text-right py-3 px-4 font-bold text-rose-700 text-xs uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expiredBatches as $batch)
                        <tr class="border-b border-gray-100 hover:bg-rose-50/30">
                            <td class="py-3.5 px-4 font-semibold text-gray-900">{{ $batch->medicine->name ?? 'Unknown' }}</td>
                            <td class="py-3.5 px-4 text-xs text-blue-600">{{ $batch->medicine->category ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs font-bold text-gray-700">{{ $batch->batch_number ?: 'Batch #' . $batch->id }}</td>
                            <td class="py-3.5 px-4 font-extrabold text-rose-700">{{ number_format($batch->quantity) }} {{ $batch->medicine->unit ?? '' }}</td>
                            <td class="py-3.5 px-4 text-xs text-gray-600">{{ $batch->release_date ? $batch->release_date->format('Y-m-d') : 'N/A' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="text-xs font-bold text-rose-600">{{ $batch->expiration_date ? $batch->expiration_date->format('Y-m-d') : 'N/A' }}</span>
                                <div class="text-[10px] font-bold text-rose-500 uppercase">Expired</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                        onclick="openDisposeModal({{ $batch->id }}, '{{ addslashes($batch->medicine->name ?? '') }}', '{{ addslashes($batch->batch_number ?: 'Batch #' . $batch->id) }}', {{ $batch->quantity }}, '{{ $batch->medicine->unit ?? 'units' }}')"
                                        class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold flex items-center gap-1 transition-colors">
                                        <span class="material-icons-outlined" style="font-size:15px;">delete_sweep</span>
                                        <span>Dispose / Trash</span>
                                    </button>
                                    <button type="button"
                                        onclick="openEditBatchModal({{ $batch->id }}, '{{ addslashes($batch->medicine->name ?? '') }}', '{{ addslashes($batch->batch_number ?? '') }}', {{ $batch->quantity }}, '{{ $batch->release_date ? $batch->release_date->format('Y-m-d') : '' }}', '{{ $batch->expiration_date ? $batch->expiration_date->format('Y-m-d') : '' }}', 'expired')"
                                        class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 flex items-center justify-center text-blue-600" title="Edit Batch">
                                        <span class="material-icons-outlined" style="font-size:16px;">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('medicine-batches.destroy', $batch->id) }}" onsubmit="return confirm('Permanently delete this expired batch without logging disposal?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="return_tab" value="expired">
                                        <button type="submit" class="w-8 h-8 rounded-lg bg-gray-100 hover:bg-red-100 flex items-center justify-center text-gray-500 hover:text-red-600" title="Delete permanently">
                                            <span class="material-icons-outlined" style="font-size:16px;">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-gray-400">
                                <span class="material-icons-outlined mb-2 text-emerald-400" style="font-size:48px;">verified</span>
                                <p class="font-semibold text-gray-600">No expired medicine batches</p>
                                <p class="text-xs mt-1">All active inventory batches are currently within their valid expiration dates.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @elseif(($activeTab ?? 'active') === 'disposal')
    {{-- DISPOSAL LOG TAB --}}
    <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-6 mb-6">
        <div class="mb-5">
            <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <span class="material-icons-outlined text-slate-700" style="font-size:22px;">delete_sweep</span>
                Expired Medicine Disposal Log
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">Complete audit trail of disposed/destroyed expired batches, including disposal method, location, and responsible nurse.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b-2 border-gray-100 bg-slate-50/70">
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Date Disposed</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Medicine & Batch</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Qty Disposed</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Method</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Location / Where Disposed</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Notes</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase tracking-wider">Disposed By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($disposedBatches as $d)
                        <tr class="border-b border-gray-100 hover:bg-slate-50/60">
                            <td class="py-3.5 px-4 text-xs text-gray-600 whitespace-nowrap">{{ $d->disposed_at ? $d->disposed_at->format('M d, Y h:i A') : '—' }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-gray-900">{{ $d->medicine->name ?? 'Deleted Medicine' }}</div>
                                <div class="text-[11px] font-mono text-gray-500">{{ $d->batch_number ?: 'Batch #' . $d->id }} · Exp: {{ $d->expiration_date ? $d->expiration_date->format('Y-m-d') : 'N/A' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-rose-700 whitespace-nowrap">{{ number_format($d->quantity) }} {{ $d->medicine->unit ?? '' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">{{ $d->disposal_method }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-medium text-gray-800">{{ $d->disposal_location }}</td>
                            <td class="py-3.5 px-4 text-xs text-gray-500">{{ $d->disposal_notes ?: '—' }}</td>
                            <td class="py-3.5 px-4 text-xs font-semibold text-gray-700">{{ $d->disposed_by ?: 'Nurse' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-gray-400">
                                <span class="material-icons-outlined mb-2" style="font-size:48px;">history</span>
                                <p class="font-medium">No disposal records yet</p>
                                <p class="text-xs mt-1">When you dispose an expired batch from the Expired Medicines tab, it will be logged here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @elseif(($activeTab ?? 'active') === 'purchase-requests')
    {{-- PURCHASE REQUESTS ON CRITICAL / LOW STOCKS TAB --}}
    <div class="space-y-5 mb-6">
        {{-- Critical & Low Stock Alert Panel --}}
        @if(($criticalAndLowMedicines ?? collect())->count() > 0)
            <div class="bg-red-50/70 border border-red-200 rounded-xl p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-red-800 flex items-center gap-1.5">
                            <span class="material-icons-outlined text-red-600" style="font-size:19px;">warning</span>
                            Critical &amp; Low Stock Medicines Requiring Purchase Request ({{ $criticalAndLowMedicines->count() }})
                        </h3>
                        <p class="text-xs text-red-700/80 mt-0.5">Click <strong>Create PR</strong> to generate an official Purchase Request for replenishment.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($criticalAndLowMedicines as $cm)
                        <div class="bg-white rounded-xl border {{ $cm->stock <= 0 ? 'border-red-300' : 'border-amber-300' }} p-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900 truncate">{{ $cm->name }}</div>
                                <div class="text-[11px] mt-0.5 {{ $cm->stock <= 0 ? 'text-red-600 font-bold' : 'text-amber-700 font-semibold' }}">
                                    Stock: {{ $cm->stock }} {{ $cm->unit }} · Reorder Level: {{ $cm->reorder_level }}
                                </div>
                            </div>
                            <button type="button"
                                onclick="openCreatePrModal({{ $cm->id }}, {{ max($cm->reorder_level * 2, 20) }})"
                                class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold whitespace-nowrap cursor-pointer shrink-0">
                                + Create PR
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Purchase Requests Table --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <span class="material-icons-outlined text-amber-600" style="font-size:22px;">shopping_cart_checkout</span>
                        Medicine Purchase Requests (PR)
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">Track replenishment requests for Critical &amp; Low Stock medicines. Receiving a PR automatically adds a new FEFO batch.</p>
                </div>
                <button type="button" onclick="openCreatePrModal('', 50)"
                    class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold rounded-lg flex items-center gap-1.5 shadow-sm cursor-pointer">
                    <span class="material-icons-outlined" style="font-size:18px;">add_shopping_cart</span>
                    <span>New Purchase Request</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b-2 border-gray-100 bg-slate-50/70">
                            <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase">PR #</th>
                            <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase">Medicine</th>
                            <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase">Priority</th>
                            <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase">Requested Qty</th>
                            <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase">Supplier / Source</th>
                            <th class="text-left py-3 px-4 font-bold text-gray-700 text-xs uppercase">Status</th>
                            <th class="text-right py-3 px-4 font-bold text-gray-700 text-xs uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchaseRequests as $pr)
                            <tr class="border-b border-gray-100 hover:bg-slate-50/50">
                                <td class="py-3.5 px-4 font-mono text-xs font-bold text-blue-700 whitespace-nowrap">
                                    {{ $pr->pr_number }}
                                    <div class="text-[10px] font-sans font-normal text-gray-400">{{ $pr->created_at->format('M d, Y') }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-gray-900">{{ $pr->medicine_name }}</div>
                                    <div class="text-[11px] text-gray-500">Stock at PR: {{ $pr->current_stock }} · Reorder: {{ $pr->reorder_level }}</div>
                                    @if($pr->notes)
                                        <div class="text-[11px] text-gray-400 italic">"{{ $pr->notes }}"</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $pr->priority === 'Critical' ? 'bg-red-50 text-red-700 border-red-200' : ($pr->priority === 'Low Stock' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200') }}">
                                        {{ $pr->priority }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-gray-900 whitespace-nowrap">+{{ number_format($pr->requested_quantity) }} {{ $pr->unit }}</td>
                                <td class="py-3.5 px-4 text-xs text-gray-700">{{ $pr->supplier ?: 'Municipal RHU / DOH' }}</td>
                                <td class="py-3.5 px-4">
                                    @if($pr->status === 'Received')
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Received</span>
                                        <div class="text-[10px] font-mono text-emerald-700 mt-0.5">{{ $pr->received_batch_number }}</div>
                                    @else
                                        <form method="POST" action="{{ route('nurse.purchase-requests.status', $pr->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" onchange="this.form.submit()" class="text-[11px] font-bold px-2.5 py-1 rounded-lg border border-gray-200 bg-gray-50 cursor-pointer">
                                                @foreach(['Pending', 'Approved', 'Ordered', 'Cancelled'] as $st)
                                                    <option value="{{ $st }}" {{ $pr->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($pr->status !== 'Received' && $pr->status !== 'Cancelled')
                                            <button type="button"
                                                onclick="openReceivePrModal({{ $pr->id }}, '{{ addslashes($pr->pr_number) }}', '{{ addslashes($pr->medicine_name) }}', {{ $pr->requested_quantity }}, '{{ $pr->unit }}')"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1 cursor-pointer whitespace-nowrap">
                                                <span class="material-icons-outlined" style="font-size:15px;">inventory</span>
                                                <span>Receive Batch</span>
                                            </button>
                                        @endif
                                        <form method="POST" action="{{ route('nurse.purchase-requests.destroy', $pr->id) }}" onsubmit="return confirm('Delete Purchase Request {{ $pr->pr_number }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-8 h-8 rounded-lg bg-gray-100 hover:bg-red-100 flex items-center justify-center text-gray-500 hover:text-red-600 cursor-pointer" title="Delete PR">
                                                <span class="material-icons-outlined" style="font-size:16px;">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12 text-gray-400">
                                    <span class="material-icons-outlined mb-2" style="font-size:48px;">shopping_cart</span>
                                    <p class="font-medium">No purchase requests yet</p>
                                    <p class="text-xs mt-1">Click <strong>New Purchase Request</strong> or <strong>+ Create PR</strong> on a critical/low stock item above.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @elseif(($activeTab ?? 'active') === 'parameters')
    {{-- NURSE INVENTORY PARAMETERS TAB --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5 sm:p-6 mb-6 max-w-2xl">
        <div class="mb-5">
            <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <span class="material-icons-outlined text-blue-600" style="font-size:22px;">tune</span>
                Nurse Inventory & System Parameters
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">Configure expiration alerts, default reorder thresholds, and patient request limits used across the system.</p>
        </div>
        <form method="POST" action="{{ route('nurse.inventory.parameters') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Expiring Soon Warning (Days)</label>
                    <input type="number" name="expiring_soon_days" min="7" max="365" required
                           value="{{ old('expiring_soon_days', $parameters['expiring_soon_days'] ?? 90) }}"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    <p class="text-[11px] text-gray-400 mt-1">Batches expiring within this many days are flagged "Expiring Soon".</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Default Reorder Level</label>
                    <input type="number" name="default_reorder_level" min="1" max="1000" required
                           value="{{ old('default_reorder_level', $parameters['default_reorder_level'] ?? 10) }}"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    <p class="text-[11px] text-gray-400 mt-1">Default Low Stock warning threshold when adding new medicines.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Default Request Limit / Patient</label>
                    <input type="number" name="default_request_limit" min="1" max="500" required
                           value="{{ old('default_request_limit', $parameters['default_request_limit'] ?? 5) }}"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    <p class="text-[11px] text-gray-400 mt-1">Default max quantity a resident can request per medicine.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Default Request Cooldown (Days)</label>
                    <input type="number" name="medicine_request_cooldown_days" min="0" max="90" required
                           value="{{ old('medicine_request_cooldown_days', $parameters['medicine_request_cooldown_days'] ?? 1) }}"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    <p class="text-[11px] text-gray-400 mt-1">Minimum waiting days between repeat requests when no dosage cycle is set.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Auto-Deactivate Inactive Accounts (Days)</label>
                    <input type="number" name="inactive_account_days" min="1" max="365" required
                           value="{{ old('inactive_account_days', $parameters['inactive_account_days'] ?? 30) }}"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    <p class="text-[11px] text-gray-400 mt-1">Resident &amp; BHW accounts with no login for this many days (default: 30 days) auto-deactivate.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Advance Inactivity Warning (Days Before)</label>
                    <input type="number" name="inactivity_warning_days" min="1" max="60" required
                           value="{{ old('inactivity_warning_days', $parameters['inactivity_warning_days'] ?? 7) }}"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    <p class="text-[11px] text-gray-400 mt-1">Notify Resident &amp; BHW accounts (in-app + SMS) this many days BEFORE auto-deactivation.</p>
                </div>
            </div>
            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <span class="material-icons-outlined" style="font-size:16px;">save</span>
                    <span>Save Parameters</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ADD Medicine Modal --}}
    <div class="modal-overlay" id="add-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-gray-900">Add New Medicine</h3>
                <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" action="{{ route('medicines.store') }}" onsubmit="finalizeAddMedicineName()">
                @csrf
                <div class="space-y-4">
                    <div class="grid grid-cols-3 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Medicine Name</label>
                            <input type="text" name="name" id="add-name" required placeholder="e.g. Paracetamol"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1" id="add-strength-label">Dosage / Strength</label>
                            <input type="text" id="add-strength" placeholder="e.g. 500mg, 120mg/5mL, 60mL"
                                oninput="syncAddFullName()"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-sm font-semibold text-gray-700">Category</label>
                                <button type="button" onclick="toggleQuickCategory('add')" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer">+ New Category</button>
                            </div>
                            <select name="category" id="add-category" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer">
                                <option value="">Select...</option>
                                @foreach(\App\Http\Controllers\MedicineController::categories() as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            <div id="add-quick-cat-wrap" class="hidden mt-2 flex items-center gap-1.5">
                                <input type="text" id="add-quick-cat-input" placeholder="New category name..."
                                    class="flex-1 px-3 py-1.5 border border-blue-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                                <button type="button" onclick="saveQuickCategory('add')" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg cursor-pointer">Add</button>
                            </div>
                            <p id="add-quick-cat-msg" class="hidden text-[11px] mt-1 font-medium"></p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Unit</label>
                            <select name="unit" id="add-unit" required onchange="handleUnitChange(this, 'add-request-limit')" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer">
                                <option value="">Select...</option>
                                <option value="tablets">Tablets</option>
                                <option value="capsules">Capsules</option>
                                <option value="bottles">Bottles</option>
                                <option value="tubes">Tubes</option>
                                <option value="pieces">Pieces</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-gray-700">Dosage & Frequency</label>
                            <span class="text-[11px] text-blue-600 font-medium">Controls patient refill cooldown</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 mb-2">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Times per day (e.g. 3)</label>
                                <div class="relative">
                                    <input type="number" name="dosage_times_per_day" id="add-dosage-times" min="1" max="24" placeholder="3"
                                        class="w-full pl-3 pr-14 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                        oninput="syncAddDosageText()">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">times/day</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Days cycle (default 1)</label>
                                <div class="relative">
                                    <input type="number" name="dosage_days" id="add-dosage-days" min="1" max="365" value="1" placeholder="1"
                                        class="w-full pl-3 pr-12 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                        oninput="syncAddDosageText()">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">day(s)</span>
                                </div>
                            </div>
                        </div>
                        <label class="block text-xs text-gray-500 mb-1">Dosage Instructions / Label</label>
                        <input type="text" name="dosage" id="add-dosage-text" placeholder="e.g. 1 tablet 3 times a day"
                            class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-gray-700">Patient Age Range / Limit</label>
                            <span class="text-[11px] text-purple-600 font-medium">Leave blank for all ages</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Minimum Age (years)</label>
                                <input type="number" name="min_age" id="add-min-age" min="0" max="130" placeholder="e.g. 12"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Maximum Age (years)</label>
                                <input type="number" name="max_age" id="add-max-age" min="0" max="130" placeholder="e.g. 60"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Stock</label>
                            <input type="number" name="stock" required min="0" placeholder="0"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Reorder Level</label>
                            <input type="number" name="reorder_level" required min="1" placeholder="10" value="{{ $parameters['default_reorder_level'] ?? 10 }}"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Request Limit / Patient</label>
                            <input type="number" name="request_limit" id="add-request-limit" required min="1" placeholder="5" value="{{ $parameters['default_request_limit'] ?? 5 }}"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                title="Maximum quantity a resident can request at one time">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Release Date</label>
                            <input type="date" name="release_date"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Expiration Date</label>
                            <input type="date" name="expiration_date"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeAddModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all shadow-sm hover:shadow-md">
                        Add Medicine
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- EDIT Medicine Modal --}}
    <div class="modal-overlay" id="edit-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-gray-900">Edit Medicine</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" id="edit-form" onsubmit="finalizeEditMedicineName()">
                @csrf
                @method('PUT')
                <div class="space-y-4">
                    <div class="grid grid-cols-3 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Medicine Name</label>
                            <input type="text" name="name" id="edit-name" required
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1" id="edit-strength-label">Dosage / Strength</label>
                            <input type="text" id="edit-strength" placeholder="e.g. 500mg, 120mg/5mL, 60mL"
                                oninput="syncEditFullName()"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-sm font-semibold text-gray-700">Category</label>
                                <button type="button" onclick="toggleQuickCategory('edit')" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer">+ New Category</button>
                            </div>
                            <select name="category" id="edit-category" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer">
                                @foreach(\App\Http\Controllers\MedicineController::categories() as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            <div id="edit-quick-cat-wrap" class="hidden mt-2 flex items-center gap-1.5">
                                <input type="text" id="edit-quick-cat-input" placeholder="New category name..."
                                    class="flex-1 px-3 py-1.5 border border-blue-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                                <button type="button" onclick="saveQuickCategory('edit')" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg cursor-pointer">Add</button>
                            </div>
                            <p id="edit-quick-cat-msg" class="hidden text-[11px] mt-1 font-medium"></p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Unit</label>
                            <select name="unit" id="edit-unit" required onchange="handleUnitChange(this, 'edit-request-limit')" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer">
                                <option value="tablets">Tablets</option>
                                <option value="capsules">Capsules</option>
                                <option value="bottles">Bottles</option>
                                <option value="tubes">Tubes</option>
                                <option value="pieces">Pieces</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-gray-700">Dosage & Frequency</label>
                            <span class="text-[11px] text-blue-600 font-medium">Controls patient refill cooldown</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 mb-2">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Times per day (e.g. 3)</label>
                                <div class="relative">
                                    <input type="number" name="dosage_times_per_day" id="edit-dosage-times" min="1" max="24" placeholder="3"
                                        class="w-full pl-3 pr-14 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                        oninput="syncEditDosageText()">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">times/day</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Days cycle (default 1)</label>
                                <div class="relative">
                                    <input type="number" name="dosage_days" id="edit-dosage-days" min="1" max="365" placeholder="1"
                                        class="w-full pl-3 pr-12 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                        oninput="syncEditDosageText()">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">day(s)</span>
                                </div>
                            </div>
                        </div>
                        <label class="block text-xs text-gray-500 mb-1">Dosage Instructions / Label</label>
                        <input type="text" name="dosage" id="edit-dosage" placeholder="e.g. 1 tablet 3 times a day after meals"
                            class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-gray-700">Patient Age Range / Limit</label>
                            <span class="text-[11px] text-purple-600 font-medium">Leave blank for all ages</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Minimum Age (years)</label>
                                <input type="number" name="min_age" id="edit-min-age" min="0" max="130" placeholder="e.g. 12"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Maximum Age (years)</label>
                                <input type="number" name="max_age" id="edit-max-age" min="0" max="130" placeholder="e.g. 60"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Reorder Level</label>
                            <input type="number" name="reorder_level" id="edit-reorder" required min="1"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Request Limit / Patient</label>
                            <input type="number" name="request_limit" id="edit-request-limit" required min="1" placeholder="5"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                title="Maximum quantity a resident can request at one time">
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50 border border-blue-100 text-xs text-blue-800">
                        <strong>FEFO Batch Protection:</strong> To add new stock with new Release &amp; Expiration dates, use the green <strong>Reorder</strong> button so older batches keep their original expiration dates. To adjust an existing batch, click the edit icon next to that batch.
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all shadow-sm hover:shadow-md">
                        Update Medicine
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- REORDER / ADD NEW BATCH Modal --}}
    <div class="modal-overlay" id="restock-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Reorder / Add New Batch</h3>
                    <p id="restock-med-label" class="text-xs text-emerald-700 font-semibold mt-0.5"></p>
                </div>
                <button type="button" onclick="closeRestockModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" id="restock-form" class="space-y-4">
                @csrf
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                    This creates a <strong>separate new batch</strong> with its own Release &amp; Expiration Date. Older or almost-expired batches remain untouched and will be dispensed first (FEFO).
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Batch / Lot Number (Optional)</label>
                        <input type="text" name="batch_number" id="restock-batch-number" placeholder="Auto-generated if blank"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Quantity to Add *</label>
                        <input type="number" name="quantity" id="restock-quantity" required min="1" placeholder="e.g. 50"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">New Release Date *</label>
                        <input type="date" name="release_date" id="restock-release-date" required value="{{ now()->toDateString() }}"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">New Expiration Date *</label>
                        <input type="date" name="expiration_date" id="restock-expiration-date" required min="{{ now()->addDay()->toDateString() }}"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeRestockModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm">Add New Batch</button>
                </div>
            </form>
        </div>
    </div>

    {{-- EDIT INDIVIDUAL BATCH Modal --}}
    <div class="modal-overlay" id="edit-batch-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Edit Batch</h3>
                    <p id="edit-batch-med-label" class="text-xs text-blue-700 font-semibold mt-0.5"></p>
                </div>
                <button type="button" onclick="closeEditBatchModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" id="edit-batch-form" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="return_tab" id="edit-batch-return-tab" value="active">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Batch Number</label>
                        <input type="text" name="batch_number" id="edit-batch-number"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Quantity *</label>
                        <input type="number" name="quantity" id="edit-batch-quantity" required min="0"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Release Date</label>
                        <input type="date" name="release_date" id="edit-batch-release"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Expiration Date</label>
                        <input type="date" name="expiration_date" id="edit-batch-expiration"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeEditBatchModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm">Save Batch</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DISPOSE EXPIRED BATCH Modal --}}
    <div class="modal-overlay" id="dispose-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-bold text-rose-700">Dispose Expired Medicine</h3>
                    <p id="dispose-batch-label" class="text-xs text-gray-600 font-semibold mt-0.5"></p>
                </div>
                <button type="button" onclick="closeDisposeModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" id="dispose-form" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Disposal Method *</label>
                    <select name="disposal_method" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/30">
                        <option value="">Select how it was disposed...</option>
                        @foreach(($disposalMethods ?? \App\Models\MedicineBatch::DISPOSAL_METHODS) as $method)
                            <option value="{{ $method }}">{{ $method }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Disposal Location / Where Disposed *</label>
                    <input type="text" name="disposal_location" required placeholder="e.g. Barangay Honrado Incinerator / Municipal MRF / Returned to RHU"
                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/30">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Remarks / Witness Notes (Optional)</label>
                    <textarea name="disposal_notes" rows="2" placeholder="e.g. Witnessed by Barangay Kagawad on Health; sealed in biohazard bag."
                        class="w-full px-3.5 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/30 resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeDisposeModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-lg shadow-sm">Confirm Disposal &amp; Log</button>
                </div>
            </form>
        </div>
    </div>

    {{-- CREATE PURCHASE REQUEST Modal --}}
    <div class="modal-overlay" id="create-pr-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-lg font-bold text-gray-900">Create Purchase Request</h3>
                <button type="button" onclick="closeCreatePrModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" action="{{ route('nurse.purchase-requests.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Medicine *</label>
                    <select name="medicine_id" id="pr-medicine-id" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                        <option value="">Select medicine...</option>
                        @foreach(($allMedicinesForPr ?? collect()) as $m)
                            <option value="{{ $m->id }}">{{ $m->name }} (Stock: {{ $m->stock }} {{ $m->unit }} · Reorder: {{ $m->reorder_level }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Requested Quantity *</label>
                        <input type="number" name="requested_quantity" id="pr-quantity" required min="1" value="50"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Supplier / Source</label>
                        <input type="text" name="supplier" value="Municipal RHU / DOH Supply" placeholder="e.g. Municipal RHU / DOH"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Justification / Notes (Optional)</label>
                    <textarea name="notes" rows="2" placeholder="e.g. Critical stock replenishment for Barangay Honrado Health Center."
                        class="w-full px-3.5 py-2 border border-gray-200 rounded-lg text-sm resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeCreatePrModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg shadow-sm">Submit Purchase Request</button>
                </div>
            </form>
        </div>
    </div>

    {{-- RECEIVE PURCHASE REQUEST -> NEW FEFO BATCH Modal --}}
    <div class="modal-overlay" id="receive-pr-modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-bold text-emerald-800">Receive Stock into New FEFO Batch</h3>
                    <p id="receive-pr-label" class="text-xs text-gray-600 font-semibold mt-0.5"></p>
                </div>
                <button type="button" onclick="closeReceivePrModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>
            <form method="POST" id="receive-pr-form" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Batch / Lot Number (Optional)</label>
                        <input type="text" name="batch_number" id="receive-pr-batch" placeholder="Auto-generated if blank"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Received Quantity *</label>
                        <input type="number" name="received_quantity" id="receive-pr-qty" required min="1"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Release Date *</label>
                        <input type="date" name="release_date" required value="{{ now()->toDateString() }}"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Expiration Date *</label>
                        <input type="date" name="expiration_date" required min="{{ now()->addDay()->toDateString() }}"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeReceivePrModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm">Receive &amp; Add Batch</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MEDICINE CATEGORY MAINTENANCE Modal --}}
    <div class="modal-overlay" id="category-modal">
        <div class="modal-content" style="max-width: 540px;">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Medicine Category Maintenance</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Add, rename, or remove medicine categories (automatically sorted A–Z).</p>
                </div>
                <button type="button" onclick="closeCategoryModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons-outlined">close</span>
                </button>
            </div>

            <form method="POST" action="{{ route('medicine-categories.store') }}" class="flex items-center gap-2 mb-4">
                @csrf
                <input type="text" name="name" required maxlength="120" placeholder="Enter new category name (e.g. Antifungal)"
                    class="flex-1 px-3.5 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                <button type="submit" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm cursor-pointer whitespace-nowrap">
                    + Add Category
                </button>
            </form>

            <div class="max-h-72 overflow-y-auto divide-y divide-gray-100 border border-gray-100 rounded-xl">
                @forelse(($medicineCategories ?? collect()) as $mc)
                    <div class="p-2.5 flex items-center justify-between gap-2 hover:bg-slate-50/70">
                        <form method="POST" action="{{ route('medicine-categories.update', $mc->id) }}" class="flex-1 flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $mc->name }}" required maxlength="120"
                                class="flex-1 px-2.5 py-1.5 border border-transparent hover:border-gray-200 focus:border-blue-400 focus:bg-white rounded-lg text-xs font-semibold text-gray-800 bg-transparent focus:outline-none">
                            <button type="submit" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold rounded-md cursor-pointer">Save</button>
                        </form>
                        <form method="POST" action="{{ route('medicine-categories.destroy', $mc->id) }}" onsubmit="return confirm('Delete category {{ addslashes($mc->name) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-md bg-red-50 hover:bg-red-100 text-red-600 flex items-center justify-center cursor-pointer" title="Delete Category">
                                <span class="material-icons-outlined" style="font-size:15px;">delete</span>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-gray-400">No categories found.</div>
                @endforelse
            </div>

            <div class="flex justify-end mt-4">
                <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg cursor-pointer">Close</button>
            </div>
        </div>
    </div>

    {{-- DELETE Confirmation Modal --}}
    <div class="modal-overlay" id="delete-modal">
        <div class="modal-content">
            <div class="text-center">
                <div class="w-16 h-16 rounded-full bg-red-50 flex items-center justify-center mx-auto mb-4">
                    <span class="material-icons-outlined text-red-500" style="font-size:32px;">delete_forever</span>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Delete Medicine</h3>
                <p class="text-sm text-gray-500 mb-6">Are you sure you want to delete <strong id="delete-name" class="text-gray-800"></strong>? This action cannot be undone.</p>
                <div class="flex justify-center gap-3">
                    <button type="button" onclick="closeDeleteModal()" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <form method="POST" id="delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-5 py-2.5 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold rounded-lg transition-all shadow-sm hover:shadow-md">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function handleUnitChange(selectEl, targetInputId, prefix) {
        const input = document.getElementById(targetInputId);
        if (input) {
            const val = (selectEl.value || '').toLowerCase();
            if (val === 'bottles') {
                input.value = 1;
            } else if (!input.value || input.value === '1') {
                input.value = 5;
            }
        }

        // Adjust strength placeholder and helper based on unit
        const p = prefix || (targetInputId.startsWith('add') ? 'add' : 'edit');
        const strengthInput = document.getElementById(`${p}-strength`);
        const strengthLabel = document.getElementById(`${p}-strength-label`);
        const unitVal = (selectEl.value || '').toLowerCase();
        
        if (strengthInput && strengthLabel) {
            if (unitVal === 'bottles') {
                strengthLabel.innerHTML = 'Dosage / Strength <span class="text-xs text-blue-600 font-normal">(e.g. 125mg/5mL, 60mL)</span>';
                strengthInput.placeholder = 'e.g. 125mg/5mL, 60mL';
            } else {
                strengthLabel.innerHTML = 'Dosage / Strength <span class="text-xs text-blue-600 font-normal">(e.g. 500mg)</span>';
                strengthInput.placeholder = 'e.g. 500mg, 250mg';
            }
        }
        
        if (p === 'add') {
            syncAddDosageText();
        } else {
            syncEditDosageText();
        }
    }

    function finalizeAddMedicineName() {
        const nameInput = document.getElementById('add-name');
        const strengthInput = document.getElementById('add-strength');
        if (nameInput && strengthInput && strengthInput.value.trim()) {
            const str = strengthInput.value.trim();
            // Append strength if not already in the name
            if (!nameInput.value.toLowerCase().includes(str.toLowerCase())) {
                nameInput.value = `${nameInput.value.trim()} ${str}`;
            }
        }
    }

    function finalizeEditMedicineName() {
        const nameInput = document.getElementById('edit-name');
        const strengthInput = document.getElementById('edit-strength');
        if (nameInput && strengthInput && strengthInput.value.trim()) {
            const str = strengthInput.value.trim();
            // Append strength if not already in the name
            if (!nameInput.value.toLowerCase().includes(str.toLowerCase())) {
                nameInput.value = `${nameInput.value.trim()} ${str}`;
            }
        }
    }

    function syncAddFullName() {
        // Automatically ensure dosage instruction hints match bottle/tablet units
        syncAddDosageText();
    }

    function syncEditFullName() {
        syncEditDosageText();
    }

    // ADD Modal
    function openAddModal() {
        document.getElementById('add-modal').classList.add('active');
    }
    function closeAddModal() {
        document.getElementById('add-modal').classList.remove('active');
    }

    function syncAddDosageText() {
        const times = document.getElementById('add-dosage-times').value;
        const days = document.getElementById('add-dosage-days').value || 1;
        const textInput = document.getElementById('add-dosage-text');
        const unit = (document.getElementById('add-unit')?.value || '').toLowerCase();
        const strength = document.getElementById('add-strength')?.value?.trim();
        
        let unitText = 'dose';
        if (unit === 'bottles') {
            unitText = strength && strength.toLowerCase().includes('ml') ? 'take prescribed mL' : '1 bottle / dose';
        } else if (unit === 'tablets') {
            unitText = '1 tablet';
        } else if (unit === 'capsules') {
            unitText = '1 capsule';
        }

        if (times && times > 0) {
            textInput.value = `${days} day(s) ${times} times a day (${unitText})`;
        }
    }

    function syncEditDosageText() {
        const times = document.getElementById('edit-dosage-times').value;
        const days = document.getElementById('edit-dosage-days').value || 1;
        const textInput = document.getElementById('edit-dosage');
        const unit = (document.getElementById('edit-unit')?.value || '').toLowerCase();
        const strength = document.getElementById('edit-strength')?.value?.trim();

        let unitText = 'dose';
        if (unit === 'bottles') {
            unitText = strength && strength.toLowerCase().includes('ml') ? 'take prescribed mL' : '1 bottle / dose';
        } else if (unit === 'tablets') {
            unitText = '1 tablet';
        } else if (unit === 'capsules') {
            unitText = '1 capsule';
        }

        if (times && times > 0) {
            textInput.value = `${days} day(s) ${times} times a day (${unitText})`;
        }
    }

    // EDIT Modal
    function openEditModal(id, name, category, stock, unit, reorder, release_date, expiration_date, request_limit, dosage, times_per_day, dosage_days, min_age, max_age) {
        document.getElementById('edit-form').action = '/nurse/medicines/' + id;
        
        // Extract strength if present at the end of name (e.g. "Paracetamol 500mg" or "Amoxicillin 125mg/5mL")
        let cleanName = name;
        let extractedStrength = '';
        const strengthMatch = name.match(/(\d+\s*(?:mg(?:\/\d+\s*ml)?|ml|g))/i);
        if (strengthMatch) {
            extractedStrength = strengthMatch[1];
        }

        document.getElementById('edit-name').value = cleanName;
        document.getElementById('edit-strength').value = extractedStrength;
        document.getElementById('edit-category').value = category;
        document.getElementById('edit-unit').value = unit;
        handleUnitChange(document.getElementById('edit-unit'), 'edit-request-limit', 'edit');
        document.getElementById('edit-dosage-times').value = times_per_day || '';
        document.getElementById('edit-dosage-days').value = dosage_days || 1;
        document.getElementById('edit-dosage').value = dosage || '';
        document.getElementById('edit-min-age').value = min_age !== null && min_age !== undefined ? min_age : '';
        document.getElementById('edit-max-age').value = max_age !== null && max_age !== undefined ? max_age : '';
        document.getElementById('edit-reorder').value = reorder;
        document.getElementById('edit-request-limit').value = request_limit || (unit === 'bottles' ? 1 : 5);
        document.getElementById('edit-modal').classList.add('active');
    }
    function closeEditModal() {
        document.getElementById('edit-modal').classList.remove('active');
    }

    // RESTOCK / REORDER NEW BATCH Modal
    function openRestockModal(medId, medName, unit) {
        document.getElementById('restock-form').action = '/nurse/medicines/' + medId + '/restock';
        document.getElementById('restock-med-label').textContent = medName + ' (' + unit + ')';
        document.getElementById('restock-batch-number').value = '';
        document.getElementById('restock-quantity').value = '';
        document.getElementById('restock-expiration-date').value = '';
        document.getElementById('restock-modal').classList.add('active');
    }
    function closeRestockModal() {
        document.getElementById('restock-modal').classList.remove('active');
    }

    // EDIT INDIVIDUAL BATCH Modal
    function openEditBatchModal(batchId, medName, batchNum, qty, relDate, expDate, returnTab) {
        document.getElementById('edit-batch-form').action = '/nurse/medicine-batches/' + batchId;
        document.getElementById('edit-batch-med-label').textContent = medName;
        document.getElementById('edit-batch-number').value = batchNum || '';
        document.getElementById('edit-batch-quantity').value = qty;
        document.getElementById('edit-batch-release').value = relDate || '';
        document.getElementById('edit-batch-expiration').value = expDate || '';
        document.getElementById('edit-batch-return-tab').value = returnTab || 'active';
        document.getElementById('edit-batch-modal').classList.add('active');
    }
    function closeEditBatchModal() {
        document.getElementById('edit-batch-modal').classList.remove('active');
    }

    // DISPOSE EXPIRED BATCH Modal
    function openDisposeModal(batchId, medName, batchNum, qty, unit) {
        document.getElementById('dispose-form').action = '/nurse/medicine-batches/' + batchId + '/dispose';
        document.getElementById('dispose-batch-label').textContent = `${medName} — ${batchNum} (${qty} ${unit})`;
        document.getElementById('dispose-modal').classList.add('active');
    }
    function closeDisposeModal() {
        document.getElementById('dispose-modal').classList.remove('active');
    }

    // CREATE PURCHASE REQUEST Modal
    function openCreatePrModal(medId, suggestedQty) {
        const sel = document.getElementById('pr-medicine-id');
        if (sel) sel.value = medId ? String(medId) : '';
        const qtyEl = document.getElementById('pr-quantity');
        if (qtyEl) qtyEl.value = suggestedQty || 50;
        document.getElementById('create-pr-modal').classList.add('active');
    }
    function closeCreatePrModal() {
        document.getElementById('create-pr-modal').classList.remove('active');
    }

    // RECEIVE PURCHASE REQUEST Modal
    function openReceivePrModal(prId, prNum, medName, qty, unit) {
        document.getElementById('receive-pr-form').action = '/nurse/purchase-requests/' + prId + '/receive';
        document.getElementById('receive-pr-label').textContent = `${prNum} — ${medName} (Requested: ${qty} ${unit})`;
        document.getElementById('receive-pr-qty').value = qty;
        document.getElementById('receive-pr-batch').value = '';
        document.getElementById('receive-pr-modal').classList.add('active');
    }
    function closeReceivePrModal() {
        document.getElementById('receive-pr-modal').classList.remove('active');
    }

    // CATEGORY MAINTENANCE Modal & Inline Quick-Add
    function openCategoryModal() {
        document.getElementById('category-modal').classList.add('active');
    }
    function closeCategoryModal() {
        document.getElementById('category-modal').classList.remove('active');
    }

    function toggleQuickCategory(prefix) {
        const wrap = document.getElementById(prefix + '-quick-cat-wrap');
        const input = document.getElementById(prefix + '-quick-cat-input');
        const msg = document.getElementById(prefix + '-quick-cat-msg');
        if (!wrap) return;
        wrap.classList.toggle('hidden');
        if (msg) msg.classList.add('hidden');
        if (!wrap.classList.contains('hidden') && input) {
            input.value = '';
            input.focus();
        }
    }

    async function saveQuickCategory(prefix) {
        const input = document.getElementById(prefix + '-quick-cat-input');
        const msg = document.getElementById(prefix + '-quick-cat-msg');
        const name = (input?.value || '').trim();
        if (!name) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch('{{ route('medicine-categories.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ name })
            });
            const data = await res.json();
            if (!res.ok) {
                const errText = data?.errors?.name?.[0] || data?.message || 'Could not add category.';
                if (msg) {
                    msg.textContent = errText;
                    msg.className = 'text-[11px] mt-1 font-medium text-red-600';
                    msg.classList.remove('hidden');
                }
                return;
            }

            // Refresh all category dropdowns alphabetically and select the new category
            const cats = data.categories || [];
            ['add-category', 'edit-category', 'filter-category'].forEach(selId => {
                const sel = document.getElementById(selId);
                if (!sel) return;
                const currentVal = selId === (prefix + '-category') ? data.category.name : sel.value;
                const firstOpt = selId === 'filter-category'
                    ? '<option value="all">All Categories</option>'
                    : (selId === 'add-category' ? '<option value="">Select...</option>' : '');
                sel.innerHTML = firstOpt + cats.map(c => `<option value="${c.replace(/"/g, '&quot;')}">${c}</option>`).join('');
                sel.value = currentVal;
            });

            document.getElementById(prefix + '-quick-cat-wrap')?.classList.add('hidden');
            if (msg) {
                msg.textContent = `Added "${data.category.name}" and selected it.`;
                msg.className = 'text-[11px] mt-1 font-medium text-emerald-600';
                msg.classList.remove('hidden');
            }
        } catch (e) {
            if (msg) {
                msg.textContent = 'Network error while adding category.';
                msg.className = 'text-[11px] mt-1 font-medium text-red-600';
                msg.classList.remove('hidden');
            }
        }
    }

    // DELETE Modal
    function openDeleteModal(id, name) {
        document.getElementById('delete-form').action = '/nurse/medicines/' + id;
        document.getElementById('delete-name').textContent = name;
        document.getElementById('delete-modal').classList.add('active');
    }
    function closeDeleteModal() {
        document.getElementById('delete-modal').classList.remove('active');
    }

    // Modals close only via X, Cancel, or form submit (disabled backdrop click & Escape)
</script>
@endsection

@extends('layouts.nurse')

@section('title', 'Returned Medicines')
@section('page-title', 'Returned & Damaged Medicines')

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-[#0c2d48] to-[#1a5a89] rounded-2xl p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-cyan-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span class="material-icons-outlined text-sm">assignment_return</span>
                Administrative Medicine Ledger
            </div>
            <h2 class="text-2xl font-bold">Returned &amp; Damaged Medicines</h2>
            <p class="text-sm text-cyan-100/80 mt-1 max-w-2xl">
                Complete official registry of medicines returned, adjusted during consultation, or written off due to damage or expiration — including patient, request, inventory impact, and staff audit details.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 shrink-0">
            <div class="px-4 py-3 bg-white/10 backdrop-blur-md rounded-xl border border-white/15 text-center">
                <p class="text-[10px] text-cyan-200 uppercase font-semibold">Total Returned</p>
                <p class="text-2xl font-extrabold text-white">{{ number_format($totalReturnedUnits) }}</p>
            </div>
            <div class="px-4 py-3 bg-emerald-500/20 backdrop-blur-md rounded-xl border border-emerald-300/30 text-center">
                <p class="text-[10px] text-emerald-200 uppercase font-semibold">Restocked</p>
                <p class="text-2xl font-extrabold text-white">{{ number_format($restockedUnits ?? 0) }}</p>
            </div>
            <div class="px-4 py-3 bg-rose-500/20 backdrop-blur-md rounded-xl border border-rose-300/30 text-center">
                <p class="text-[10px] text-rose-200 uppercase font-semibold">Damaged / Discarded</p>
                <p class="text-2xl font-extrabold text-white">{{ number_format($damagedUnits ?? 0) }}</p>
            </div>
            <div class="px-4 py-3 bg-white/10 backdrop-blur-md rounded-xl border border-white/15 text-center">
                <p class="text-[10px] text-cyan-200 uppercase font-semibold">Total Logs</p>
                <p class="text-2xl font-extrabold text-white">{{ number_format($totalRecords) }}</p>
            </div>
        </div>
    </div>

    {{-- Main Container --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-5 sm:p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-gray-100">
            <div>
                <h3 class="font-bold text-[#1a5a89] text-base">Complete Return &amp; Damage History</h3>
                <p class="text-xs text-gray-500 mt-0.5">Full transaction, patient, medicine, quantity adjustment, stock disposition, and staff audit trail.</p>
            </div>

            {{-- Filter & Search --}}
            <form method="GET" action="{{ route('nurse.returns') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full md:w-auto">
                <select name="disposition" onchange="this.form.submit()"
                        class="px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#3ac1eb]/40 cursor-pointer">
                    <option value="all" {{ ($disposition ?? 'all') === 'all' ? 'selected' : '' }}>All Dispositions</option>
                    <option value="restocked" {{ ($disposition ?? 'all') === 'restocked' ? 'selected' : '' }}>Returned to Stock</option>
                    <option value="damaged" {{ ($disposition ?? 'all') === 'damaged' ? 'selected' : '' }}>Damaged / Not Restocked</option>
                </select>
                <div class="relative w-full sm:w-72">
                    <span class="material-icons-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" style="font-size:18px;">search</span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search patient, medicine, REQ ID, reason..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#3ac1eb]/40 focus:border-[#3ac1eb] transition-all">
                </div>
            </form>
        </div>

        @if($returns->isEmpty())
            <div class="py-16 text-center text-gray-400">
                <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-3">
                    <span class="material-icons-outlined" style="font-size: 32px;">verified</span>
                </div>
                <p class="text-base font-bold text-gray-700">No Returned or Damaged Medicines Recorded</p>
                <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">
                    {{ request('search') || ($disposition ?? 'all') !== 'all' ? 'No logs match your current search or filter.' : 'All medicine disbursements are accounted for with no returned or damaged adjustments.' }}
                </p>
            </div>
        @else
            <div class="space-y-4 mt-5">
                @foreach($returns as $item)
                    @php
                        $isRestocked = in_array(strtolower(trim((string) $item->reason)), [
                            'dosage adjusted during consultation',
                            'dosage adjusted by nurse during consultation',
                            'patient declined / partially returned'
                        ], true);
                        $req = $item->medicineRequest;
                        $med = $item->medicine;
                        $usr = $item->user;
                        $rec = $item->recorder;
                        $unit = $med ? $med->unit : 'unit(s)';
                        $reqCode = $req ? ($req->request_id ?: ('REQ-' . str_pad($req->id, 3, '0', STR_PAD_LEFT))) : ('REQ-' . str_pad($item->medicine_request_id, 3, '0', STR_PAD_LEFT));
                        $phoneDisplay = $usr && !\App\Support\PhoneNumber::isPlaceholder($usr->phone_number) ? $usr->phone_number : 'No phone on file';
                        $deliveryLabel = $req ? ($req->delivery_method === 'delivery' ? 'Home Delivery' : 'Health Center Pickup') : 'N/A';
                    @endphp

                    <div class="border rounded-2xl p-4 sm:p-5 transition-all hover:shadow-md {{ $isRestocked ? 'border-emerald-200/80 bg-emerald-50/15' : 'border-amber-200/80 bg-amber-50/15' }}">
                        {{-- Top Header Row --}}
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3.5 border-b border-gray-100">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border {{ $isRestocked ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-rose-50 text-rose-600 border-rose-200' }}">
                                    <span class="material-icons-outlined" style="font-size: 21px;">{{ $isRestocked ? 'assignment_return' : 'report_problem' }}</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="text-sm sm:text-base font-bold text-gray-900">{{ $item->medicine_name }}</h4>
                                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold font-mono">{{ $reqCode }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $isRestocked ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-rose-100 text-rose-800 border-rose-200' }}">
                                            {{ $isRestocked ? 'Returned to Stock' : 'Damaged / Not Restocked' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-600 mt-1">
                                        Requested: <strong class="text-gray-900">{{ $item->previous_quantity }} {{ $unit }}</strong>
                                        <span class="mx-1 text-gray-400">&rarr;</span>
                                        Final Given: <strong class="text-emerald-700">{{ $item->new_quantity }} {{ $unit }}</strong>
                                        <span class="mx-1.5 text-gray-300">|</span>
                                        Returned / Deducted: <strong class="text-rose-700">{{ $item->quantity_returned }} {{ $unit }}</strong>
                                    </p>
                                </div>
                            </div>

                            <div class="text-left md:text-right shrink-0">
                                <div class="text-xs font-bold text-gray-800">{{ $item->created_at->format('M d, Y · h:i A') }}</div>
                                <div class="text-[11px] text-gray-500 mt-0.5">
                                    Recorded by: <strong class="text-gray-700">{{ $rec ? trim($rec->first_name . ' ' . $rec->last_name) : 'Healthcare Staff' }}</strong>
                                    @if($rec && $rec->role)
                                        <span class="uppercase text-[10px] font-bold text-blue-600">({{ $rec->role }})</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Detailed Information Grid --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3.5 text-xs">
                            {{-- 1. Medicine & Inventory Details --}}
                            <div class="bg-white rounded-xl border border-gray-100 p-3 space-y-1.5">
                                <div class="text-[10px] font-bold text-blue-700 uppercase tracking-wider flex items-center gap-1">
                                    <span class="material-icons-outlined" style="font-size:14px;">medication</span>
                                    Medicine Details
                                </div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Category:</span><span class="font-semibold text-gray-800 text-right">{{ $med->category ?? 'N/A' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Unit:</span><span class="font-semibold text-gray-800 text-right capitalize">{{ $unit }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Dosage:</span><span class="font-medium text-gray-700 text-right">{{ $med->dosage ?? 'N/A' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Current Stock:</span><span class="font-bold text-emerald-700 text-right">{{ $med ? number_format($med->stock) . ' ' . $unit : 'N/A' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Active Expiry:</span><span class="font-semibold text-gray-700 text-right">{{ $med && $med->expiration_date ? \Carbon\Carbon::parse($med->expiration_date)->format('M d, Y') : 'N/A' }}</span></div>
                            </div>

                            {{-- 2. Patient & Requester Details --}}
                            <div class="bg-white rounded-xl border border-gray-100 p-3 space-y-1.5">
                                <div class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider flex items-center gap-1">
                                    <span class="material-icons-outlined" style="font-size:14px;">person</span>
                                    Patient / Resident Details
                                </div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Resident Account:</span><span class="font-semibold text-gray-800 text-right">{{ $usr ? trim($usr->first_name . ' ' . $usr->last_name) : 'Unknown Resident' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Phone:</span><span class="font-medium text-gray-700 text-right">{{ $phoneDisplay }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Classification:</span><span class="font-semibold text-gray-800 text-right">{{ $usr->patient_classification ?? 'Regular Patient' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Actual Patient:</span><span class="font-semibold text-gray-800 text-right">{{ $req ? $req->actual_patient_name : ($usr ? trim($usr->first_name . ' ' . $usr->last_name) : 'N/A') }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Address / Purok:</span><span class="font-medium text-gray-700 text-right">{{ $usr->address ?? 'Barangay Honrado' }}</span></div>
                            </div>

                            {{-- 3. Transaction & Return Details --}}
                            <div class="bg-white rounded-xl border border-gray-100 p-3 space-y-1.5">
                                <div class="text-[10px] font-bold text-amber-700 uppercase tracking-wider flex items-center gap-1">
                                    <span class="material-icons-outlined" style="font-size:14px;">receipt_long</span>
                                    Transaction &amp; Return Info
                                </div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Method:</span><span class="font-semibold text-gray-800 text-right">{{ $deliveryLabel }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Request Status:</span><span class="font-semibold text-blue-700 text-right">{{ $req->status ?? 'N/A' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Receipt #:</span><span class="font-mono font-semibold text-gray-800 text-right">{{ $req->receipt_number ?? 'Not yet issued' }}</span></div>
                                <div class="flex justify-between gap-2"><span class="text-gray-500">Delivered / Claimed:</span><span class="font-medium text-gray-700 text-right">{{ $req && ($req->delivered_by || $req->claimed_by) ? trim(($req->delivered_by ? 'By ' . $req->delivered_by : '') . ($req->claimed_by ? ' / Claimed: ' . $req->claimed_by : '')) : 'Pending / N/A' }}</span></div>
                                <div class="pt-1 border-t border-gray-100">
                                    <span class="text-gray-500 block">Return / Adjustment Reason:</span>
                                    <span class="font-semibold text-gray-900">{{ $item->reason }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($returns->hasPages())
                <div class="mt-6 pt-4 border-t border-gray-100">
                    {{ $returns->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection

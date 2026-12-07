<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Schedule;
use App\Models\Consultation;
use App\Models\AppNotification;
use App\Rules\PhilippineMobile;
use App\Support\PhoneNumber;
use Carbon\Carbon;

class WalkinController extends Controller
{
    /**
     * Store a new walk-in patient.
     *
     * This creates a resident user account (auto-verified, no password required for login
     * since they are walk-ins). It also creates a walk-in schedule entry so the nurse
     * can see them in the scheduling system, and sends notifications.
     */
    public function store(Request $request)
    {
        PhoneNumber::mergeNormalized($request, ['phone_number']);

        $validated = $request->validate([
            'first_name'    => 'required|string|max:255',
            'last_name'     => 'required|string|max:255',
            'dob'           => 'nullable|date',
            'age'           => 'nullable|integer|min:0|max:130',
            'agecategory'            => 'nullable|string|max:100',
            'patient_classification' => 'nullable|string|in:Regular Patient,PWD,Senior Citizen',
            'gender'                 => 'nullable|string|in:Male,Female',
            'phone_number'           => [
                'nullable',
                new PhilippineMobile,
                Rule::unique('users', 'phone_number')->where(fn ($q) => $q->where('registration_unverified', false)),
            ],
            'address'                => 'nullable|string|max:500',
            'purpose'                => 'required|string|max:255',
            'symptoms'               => 'nullable|string|max:1000',
        ]);

        // Calculate age from dob if age not explicitly provided
        $age = isset($validated['age']) && $validated['age'] !== null ? (int) $validated['age'] : null;
        if ($age === null && !empty($validated['dob'])) {
            try {
                $age = Carbon::parse($validated['dob'])->age;
            } catch (\Exception $e) {}
        }

        // Determine age category
        $ageCategory = null;
        if ($age !== null) {
            $ageCategory = User::resolveAgeCategory($age);
        } elseif (!empty($validated['agecategory']) && $validated['agecategory'] !== 'Age Category') {
            $ageCategory = $validated['agecategory'];
        }

        // Check if a resident user with same phone already exists (never overwrite Nurse/BHW accounts)
        $existingUser = null;
        if (!empty($validated['phone_number'])) {
            $existingUser = User::registered()
                ->where('role', 'resident')
                ->where('phone_number', $validated['phone_number'])
                ->first();
        }

        $patientClassification = $validated['patient_classification'] ?? 'Regular Patient';
        $isSenior = ($age !== null && $age >= 60) || ($age === null && strtolower((string) $ageCategory) === 'senior citizen');
        if ($isSenior && $patientClassification !== 'PWD') {
            $patientClassification = 'Senior Citizen';
        } elseif (!$isSenior && $patientClassification === 'Senior Citizen') {
            $patientClassification = 'Regular Patient';
        }

        if ($existingUser) {
            // Use the existing resident — update provided fields (preserving age = 0 for infants)
            $updateData = array_filter([
                'dob'                    => $validated['dob'] ?? null,
                'age'                    => $age,
                'age_category'           => $ageCategory,
                'patient_classification' => $patientClassification,
                'gender'                 => $validated['gender'] ?? null,
                'address'                => $validated['address'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');
            $existingUser->update($updateData);
            $user = $existingUser;
        } else {
            // Create a new resident account — auto-approved, walk-in type
            // Generate a unique phone number if not provided
            if (!empty($validated['phone_number'])) {
                User::purgeUnverifiedRegistration($validated['phone_number']);
            }
            $phoneNumber = $validated['phone_number'] ?: 'WALKIN-' . time() . '-' . rand(1000, 9999);

            $user = User::create([
                'first_name'             => $validated['first_name'],
                'last_name'              => $validated['last_name'],
                'phone_number'           => $phoneNumber,
                'password'               => Hash::make('walkin_' . time()), // Default password
                'role'                   => 'resident',
                'status'                 => 'active', // Auto-approved since BHW registers in-person
                'dob'                    => $validated['dob'] ?? null,
                'age'                    => $age,
                'age_category'           => $ageCategory,
                'patient_classification' => $patientClassification,
                'gender'                 => $validated['gender'] ?? null,
                'address'                => $validated['address'] ?? 'Barangay Honrado',
            ]);

            // Record Account History Log: Account Created by BHW
            \App\Models\AccountLog::record(
                $user,
                'Account Created',
                "Walk-in patient account registered in person by BHW " . (auth()->check() ? trim(auth()->user()->first_name . ' ' . auth()->user()->last_name) : 'Staff') . " for {$validated['purpose']}.",
                auth()->check() ? trim(auth()->user()->first_name . ' ' . auth()->user()->last_name) : 'BHW Staff',
                'bhw'
            );
        }

        // Create a Walk-in schedule entry so it appears in the Nurse scheduling system
        Schedule::create([
            'user_id'        => $user->id,
            'patient_name'   => $validated['first_name'] . ' ' . $validated['last_name'],
            'type'           => 'Walk-in',
            'service'        => $validated['purpose'],
            'scheduled_date' => Carbon::today(),
            'scheduled_time' => Carbon::now()->format('H:i:s'),
            'notes'          => $validated['symptoms'] ?? null,
            'status'         => 'Pending',
        ]);

        // Automatically record the walk-in patient in Nurse Consultations with status 'Walk-in'
        $bhwDisplayName = auth()->check()
            ? ('BHW ' . trim(auth()->user()->first_name . ' ' . auth()->user()->last_name))
            : 'BHW Staff';

        Consultation::create([
            'user_id'           => $user->id,
            'patient_name'      => trim($validated['first_name'] . ' ' . $validated['last_name']),
            'patient_age'       => $age ?? $user->age,
            'patient_gender'    => $validated['gender'] ?? $user->gender,
            'address'           => $validated['address'] ?? ($user->address ?? 'Barangay Honrado'),
            'disease_case'      => $validated['purpose'] ?: 'General Consultation',
            'symptoms'          => $validated['symptoms'] ?? null,
            'diagnosis'         => 'Walk-in Visit: ' . $validated['purpose'],
            'treatment_notes'   => 'Walk-in patient registered by ' . $bhwDisplayName . '.',
            'consultation_date' => Carbon::today(),
            'attending_nurse'   => $bhwDisplayName,
            'status'            => 'Walk-in',
        ]);

        // Notify the BHW who registered this patient
        AppNotification::create([
            'user_id' => auth()->id(),
            'type'    => 'success',
            'title'   => 'Walk-in patient registered',
            'message' => $validated['first_name'] . ' ' . $validated['last_name'] . ' — ' . $validated['purpose'],
        ]);

        // Also notify all nurses about the new walk-in
        $nurses = User::where('role', 'nurse')->get();
        foreach ($nurses as $nurse) {
            AppNotification::create([
                'user_id' => $nurse->id,
                'type'    => 'info',
                'title'   => 'New walk-in patient',
                'message' => $validated['first_name'] . ' ' . $validated['last_name'] . ' registered by BHW ' . auth()->user()->first_name . ' for ' . $validated['purpose'],
            ]);
        }

        // Notify the resident themselves (if their account exists)
        AppNotification::create([
            'user_id' => $user->id,
            'type'    => 'info',
            'title'   => 'Walk-in visit registered',
            'message' => 'Your walk-in visit for "' . $validated['purpose'] . '" has been registered at the health center.',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Walk-in patient registered successfully.',
            'patient' => [
                'id'   => $user->id,
                'name' => $user->first_name . ' ' . $user->last_name,
            ],
        ]);
    }

    /**
     * Get recent walk-in registrations for display.
     */
    public function recent()
    {
        $recentWalkins = Schedule::where('type', 'Walk-in')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->map(function ($schedule) {
                return [
                    'id'           => $schedule->id,
                    'patient_name' => $schedule->patient_name,
                    'service'      => $schedule->service,
                    'date'         => $schedule->scheduled_date->format('Y-m-d'),
                    'time'         => Carbon::parse($schedule->scheduled_time)->format('g:i A'),
                    'status'       => $schedule->status,
                    'notes'        => $schedule->notes,
                ];
            });

        return response()->json($recentWalkins);
    }
}

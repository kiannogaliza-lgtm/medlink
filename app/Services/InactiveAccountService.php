<?php

namespace App\Services;

use App\Models\AccountLog;
use App\Models\AppNotification;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\SmsTemplates;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class InactiveAccountService
{
    public const CACHE_KEY = 'medlink_inactive_accounts_last_check';

    public function __construct(private readonly SmsService $sms) {}

    /**
     * Automatically deactivate active Resident & BHW accounts that have been inactive
     * for at least $days (default 30 days / 1 month from SystemSetting).
     *
     * @return array{checked: bool, count: int, days: int, users: array<int, string>}
     */
    public function deactivateInactiveAccounts(?int $days = null, bool $force = false): array
    {
        $days = $days ?? SystemSetting::getInt('inactive_account_days', 30);
        if ($days < 1) {
            return ['checked' => false, 'count' => 0, 'days' => $days, 'users' => []];
        }

        if (!$force && Cache::has(self::CACHE_KEY)) {
            return ['checked' => false, 'count' => 0, 'days' => $days, 'users' => []];
        }

        Cache::put(self::CACHE_KEY, now()->toIso8601String(), now()->addMinutes(5));

        $cutoff = Carbon::now()->subDays($days);

        // 1) Send advance warning notifications BEFORE deactivation (default: 7 days before cutoff)
        $warningWindowDays = SystemSetting::getInt('inactivity_warning_days', 7);
        $warnedNames = [];

        if ($warningWindowDays > 0 && $warningWindowDays < $days) {
            $warnCutoff = Carbon::now()->subDays($days - $warningWindowDays);
            $upcomingInactive = User::registered()
                ->whereIn('role', ['resident', 'bhw'])
                ->where('status', 'active')
                ->where(function ($q) use ($warnCutoff, $cutoff) {
                    $q->where(function ($sub) use ($warnCutoff, $cutoff) {
                        $sub->whereNotNull('last_login_at')
                            ->where('last_login_at', '<=', $warnCutoff)
                            ->where('last_login_at', '>', $cutoff);
                    })->orWhere(function ($sub) use ($warnCutoff, $cutoff) {
                        $sub->whereNull('last_login_at')
                            ->where('created_at', '<=', $warnCutoff)
                            ->where('created_at', '>', $cutoff);
                    });
                })
                ->get();

            if ($upcomingInactive->isNotEmpty()) {
                $activeNursesForWarn = User::where('role', 'nurse')->where('status', 'active')->get(['id']);

                foreach ($upcomingInactive as $u) {
                    // Avoid duplicate warning notifications within the warning window
                    $alreadyWarned = AppNotification::where('user_id', $u->id)
                        ->where('title', 'Account Inactivity Warning')
                        ->where('created_at', '>=', Carbon::now()->subDays($warningWindowDays))
                        ->exists();

                    if ($alreadyWarned) {
                        continue;
                    }

                    $refDate = $u->last_login_at ?? $u->created_at ?? now();
                    $daysInactive = max(1, (int) $refDate->diffInDays(now()));
                    $daysRemaining = max(1, $days - $daysInactive);
                    $fullName = trim($u->first_name . ' ' . $u->last_name);
                    $roleLabel = $u->role === 'bhw' ? 'BHW' : 'Resident';
                    $phoneLabel = PhoneNumber::isPlaceholder($u->phone_number) ? 'No phone' : $u->phone_number;

                    // Notify the Resident / BHW account directly
                    AppNotification::create([
                        'user_id' => $u->id,
                        'type'    => 'warning',
                        'title'   => 'Account Inactivity Warning',
                        'message' => "Your MedLink {$roleLabel} account has been inactive for {$daysInactive} day(s) and will be automatically deactivated in {$daysRemaining} day(s). Please sign in soon to keep your account active.",
                    ]);

                    // Notify active Nurses so they have advance visibility
                    foreach ($activeNursesForWarn as $nurse) {
                        AppNotification::create([
                            'user_id' => $nurse->id,
                            'type'    => 'info',
                            'title'   => "Inactivity Warning Sent ({$roleLabel})",
                            'message' => "{$fullName} ({$roleLabel}, {$phoneLabel}) has been inactive for {$daysInactive} day(s) and will auto-deactivate in {$daysRemaining} day(s) unless they log in.",
                        ]);
                    }

                    AccountLog::record(
                        $u,
                        'Inactivity Warning Sent',
                        "Advance inactivity warning sent ({$daysInactive} days inactive; {$daysRemaining} day(s) before auto-deactivation).",
                        'System (Auto-Inactivity)',
                        'system'
                    );

                    if (PhoneNumber::isSendable($u->phone_number)) {
                        $smsBody = SmsTemplates::fit(
                            "MEDLINK: Your {$roleLabel} account will be deactivated in {$daysRemaining} day(s) due to inactivity. Please log in to keep it active."
                        );
                        $this->sms->sendAfterResponse($u->phone_number, $smsBody, 'account_inactivity_warning', $u);
                    }

                    $warnedNames[] = $fullName;
                }
            }
        }

        // 2) Auto-deactivate accounts that have reached or passed the full inactivity threshold
        $inactiveUsers = User::registered()
            ->whereIn('role', ['resident', 'bhw'])
            ->where('status', 'active')
            ->where(function ($q) use ($cutoff) {
                $q->where(function ($sub) use ($cutoff) {
                    $sub->whereNotNull('last_login_at')
                        ->where('last_login_at', '<=', $cutoff);
                })->orWhere(function ($sub) use ($cutoff) {
                    $sub->whereNull('last_login_at')
                        ->where('created_at', '<=', $cutoff);
                });
            })
            ->get();

        if ($inactiveUsers->isEmpty()) {
            return ['checked' => true, 'count' => 0, 'warned' => count($warnedNames), 'days' => $days, 'users' => [], 'warned_users' => $warnedNames];
        }

        $activeNurses = User::where('role', 'nurse')
            ->where('status', 'active')
            ->get(['id']);

        $deactivatedNames = [];

        foreach ($inactiveUsers as $user) {
            $fullName = trim($user->first_name . ' ' . $user->last_name);
            $roleLabel = $user->role === 'bhw' ? 'BHW' : 'Resident';
            $lastActive = $user->last_login_at
                ? $user->last_login_at->format('M d, Y')
                : ($user->created_at ? 'Never logged in (created ' . $user->created_at->format('M d, Y') . ')' : 'Unknown');
            $phoneLabel = PhoneNumber::isPlaceholder($user->phone_number) ? 'No phone' : $user->phone_number;

            $user->update([
                'status'               => 'inactive',
                'active_session_token' => null,
            ]);

            AccountLog::record(
                $user,
                'Account Deactivated',
                "Automatically deactivated due to {$days}+ days of inactivity (last active: {$lastActive}).",
                'System (Auto-Inactivity)',
                'system'
            );

            // Notify the affected user (visible if reactivated later)
            AppNotification::create([
                'user_id' => $user->id,
                'type'    => 'warning',
                'title'   => 'Account Deactivated Due to Inactivity',
                'message' => "Your MedLink {$roleLabel} account was automatically deactivated after {$days} days of inactivity. Please contact Barangay Honrado Health Center to reactivate it.",
            ]);

            // Notify all active Nurses so they can review, reactivate, or delete
            foreach ($activeNurses as $nurse) {
                AppNotification::create([
                    'user_id' => $nurse->id,
                    'type'    => 'warning',
                    'title'   => "Inactive Account Auto-Deactivated ({$roleLabel})",
                    'message' => "{$fullName} ({$roleLabel}, {$phoneLabel}) was inactive for {$days}+ days (last active: {$lastActive}) and has been automatically deactivated. You may review, reactivate, or delete this account in User Management.",
                ]);
            }

            // Send SMS notice if user has a valid PH mobile number
            if (PhoneNumber::isSendable($user->phone_number)) {
                $smsBody = SmsTemplates::fit(
                    "MEDLINK: Your {$roleLabel} account was deactivated after {$days} days of inactivity. Visit Barangay Honrado Health Center to reactivate."
                );
                $this->sms->sendAfterResponse($user->phone_number, $smsBody, 'account_inactive_deactivated', $user);
            }

            $deactivatedNames[] = $fullName;
        }

        return [
            'checked'      => true,
            'count'        => count($deactivatedNames),
            'warned'       => count($warnedNames),
            'days'         => $days,
            'users'        => $deactivatedNames,
            'warned_users' => $warnedNames,
        ];
    }

    /**
     * Notify affected user (if still exists) and active Nurses when a Nurse manually
     * disables or deletes a Resident or BHW account.
     */
    public function notifyAccountStatusAction(User $user, string $action, string $actorName): void
    {
        if (!in_array($user->role, ['resident', 'bhw'], true)) {
            return;
        }

        $fullName = trim($user->first_name . ' ' . $user->last_name);
        $roleLabel = $user->role === 'bhw' ? 'BHW' : 'Resident';
        $phoneLabel = PhoneNumber::isPlaceholder($user->phone_number) ? 'No phone' : $user->phone_number;

        $activeNurses = User::where('role', 'nurse')
            ->where('status', 'active')
            ->get(['id']);

        if ($action === 'deactivated') {
            AppNotification::create([
                'user_id' => $user->id,
                'type'    => 'warning',
                'title'   => 'Account Disabled by Health Center',
                'message' => "Your MedLink {$roleLabel} account was disabled by Nurse {$actorName}. Please contact Barangay Honrado Health Center for assistance.",
            ]);

            foreach ($activeNurses as $nurse) {
                AppNotification::create([
                    'user_id' => $nurse->id,
                    'type'    => 'warning',
                    'title'   => "Account Disabled ({$roleLabel})",
                    'message' => "Nurse {$actorName} disabled {$fullName} ({$roleLabel}, {$phoneLabel}). Logged in Account History.",
                ]);
            }

            if (PhoneNumber::isSendable($user->phone_number)) {
                $smsBody = SmsTemplates::fit(
                    "MEDLINK: Your {$roleLabel} account was disabled by Barangay Honrado Health Center. Contact the health center for assistance."
                );
                $this->sms->sendAfterResponse($user->phone_number, $smsBody, 'account_disabled', $user);
            }
        } elseif ($action === 'deleted') {
            $wasInactive = $user->status === 'inactive';
            $reasonText = $wasInactive ? 'after inactivity / deactivation' : 'by administrative action';

            foreach ($activeNurses as $nurse) {
                AppNotification::create([
                    'user_id' => $nurse->id,
                    'type'    => 'error',
                    'title'   => "Account Deleted ({$roleLabel})",
                    'message' => "Nurse {$actorName} permanently deleted {$fullName} ({$roleLabel}, {$phoneLabel}) {$reasonText}. Logged in Account History.",
                ]);
            }

            if (PhoneNumber::isSendable($user->phone_number)) {
                $smsBody = SmsTemplates::fit(
                    "MEDLINK: Your {$roleLabel} account was deleted by Barangay Honrado Health Center ({$reasonText}). Contact the health center if needed."
                );
                $this->sms->sendAfterResponse($user->phone_number, $smsBody, 'account_deleted', null);
            }
        }
    }
}

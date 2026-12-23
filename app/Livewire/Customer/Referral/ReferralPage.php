<?php

namespace App\Livewire\Customer\Referral;

use App\Models\Referral;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.customer')]
class ReferralPage extends Component
{
    use WithPagination;

    public function render()
    {
        $customer = auth()->guard('customer')->user();
        $customer->ensureReferralCode();

        $referrals = $customer->referrals()
            ->with('referred')
            ->orderByDesc('created_at')
            ->paginate(20);

        $stats = [
            'total' => $customer->referrals()->count(),
            'rewarded' => $customer->referrals()->where('is_rewarded', true)->count(),
            'pending' => $customer->referrals()->where('is_rewarded', false)->count(),
            'total_points' => (int) $customer->referrals()->sum('reward_points'),
        ];

        return view('livewire.customer.referral.referral-page', [
            'referralCode' => $customer->referral_code,
            'referralLink' => route('register', ['ref' => $customer->referral_code]),
            'rewardPoints' => Referral::rewardPoints(),
            'referrals' => $referrals,
            'stats' => $stats,
        ]);
    }
}

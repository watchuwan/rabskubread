<?php

namespace App\Livewire\Customer\Loyalty;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.customer')]
class LoyaltyPage extends Component
{
    use WithPagination;

    public function render()
    {
        $customer = auth()->guard('customer')->user();

        return view('livewire.customer.loyalty.loyalty-page', [
            'balance' => $customer->loyalty_balance,
            'transactions' => $customer->loyaltyPoints()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }
}

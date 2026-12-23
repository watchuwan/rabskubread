<?php

namespace App\Livewire\Customer\Comparison;

use App\Models\ProductComparison;
use Livewire\Attributes\On;
use Livewire\Component;

class ComparisonCounter extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('comparison-updated')]
    public function refreshCount(): void
    {
        $customerId = auth('customer')->id();

        $this->count = $customerId ? ProductComparison::countForCustomer($customerId) : 0;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.comparison.comparison-counter');
    }
}

<?php

namespace App\Livewire\Customer\Order;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.customer')]
class OrderHistory extends Component
{
    use WithPagination;

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function getOrdersProperty()
    {
        $customer = auth()->guard('customer')->user();
        
        $query = Order::query()
            ->where('customer_id', $customer->id)
            ->with(['items.product' => fn ($q) => $q->withTrashed()])
            ->orderBy('created_at', 'desc');

        if (in_array($this->statusFilter, Order::STATUSES, true)) {
            $query->where('status', $this->statusFilter);
        }

        return $query->paginate(10);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.order.order-history', [
            'orders' => $this->orders,
        ]);
    }
}

<?php

namespace App\Livewire\Customer\Comparison;

use App\Models\Product;
use App\Models\ProductComparison;
use Livewire\Attributes\On;
use Livewire\Component;

class ComparisonButton extends Component
{
    public int $productId;

    public bool $isCompared = false;

    /** 'icon' (product cards) or 'button' (product detail). */
    public string $variant = 'icon';

    public function mount(int $productId, string $variant = 'icon'): void
    {
        $this->productId = $productId;
        $this->variant = $variant;
        $this->syncState();
    }

    #[On('comparison-updated')]
    public function syncState(): void
    {
        $customerId = auth('customer')->id();

        $this->isCompared = $customerId !== null && ProductComparison::where('customer_id', $customerId)
            ->where('product_id', $this->productId)
            ->exists();
    }

    public function toggle(): void
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            $this->redirect(route('login'), navigate: true);
            return;
        }

        if (! $customer->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'), navigate: true);
            return;
        }

        $existing = ProductComparison::where('customer_id', $customer->id)
            ->where('product_id', $this->productId)
            ->first();

        if ($existing) {
            $existing->delete();
            $this->isCompared = false;
            $this->dispatch('toast', message: 'Dihapus dari perbandingan', type: 'info');
            $this->dispatch('comparison-updated');
            return;
        }

        if (! Product::visible()->whereKey($this->productId)->exists()) {
            $this->dispatch('toast', message: 'Produk tidak tersedia', type: 'error');
            return;
        }

        if (ProductComparison::countForCustomer($customer->id) >= ProductComparison::MAX_ITEMS) {
            $this->dispatch('toast', message: 'Maksimal 4 produk untuk dibandingkan', type: 'error');
            return;
        }

        ProductComparison::create(['customer_id' => $customer->id, 'product_id' => $this->productId]);
        $this->isCompared = true;
        $this->dispatch('toast', message: 'Ditambahkan ke perbandingan', type: 'success');
        $this->dispatch('comparison-updated');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.comparison.comparison-button');
    }
}

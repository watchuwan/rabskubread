<?php

namespace App\Livewire\Customer\Comparison;

use App\Models\ProductComparison;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class ComparisonPage extends Component
{
    public function removeFromComparison(int $productId): void
    {
        ProductComparison::where('customer_id', auth('customer')->id())
            ->where('product_id', $productId)
            ->delete();

        $this->dispatch('comparison-updated');
        $this->dispatch('toast', message: 'Produk dihapus dari perbandingan', type: 'info');
    }

    public function clearAll(): void
    {
        auth('customer')->user()->comparisons()->delete();

        $this->dispatch('comparison-updated');
        $this->dispatch('toast', message: 'Perbandingan dikosongkan', type: 'info');
    }

    public function render(): \Illuminate\View\View
    {
        $products = ProductComparison::getForCustomer(auth('customer')->id())
            ->pluck('product');

        return view('livewire.customer.comparison.comparison-page', [
            'products' => $products,
        ])->title('Bandingkan Produk');
    }
}

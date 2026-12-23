<?php

namespace App\Livewire\Customer;

use App\Models\{Category, Customer, Product, ProductReview, Promotion, Voucher};
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout("layouts.customer")]
class Home extends Component
{
    public function render(): \Illuminate\View\View
    {
        $categories = Category::active()
            ->withProductCount()
            ->with("media")
            ->orderBy("sort_order")
            ->get();

        $featuredProducts = Product::visible()
            ->inStock()
            ->with(["category", "media"])
            ->orderBy("view_count", "desc")
            ->limit(8)
            ->get();

        $heroProducts = Product::visible()
            ->inStock()
            ->with(["category", "media"])
            ->orderBy("view_count", "desc")
            ->limit(3)
            ->get();

        $newProducts = Product::visible()
            ->inStock()
            ->with(["category", "media"])
            ->latest()
            ->limit(4)
            ->get();

        $reviews = ProductReview::with(["product", "customer"])
            ->where("is_approved", true)
            ->whereHas("product", fn ($q) => $q->visible())
            ->latest()
            ->limit(6)
            ->get();

        $vouchers = Voucher::where("is_active", true)
            ->where("valid_from", "<=", now())
            ->where("valid_until", ">=", now())
            ->where(fn ($q) => $q->whereNull("usage_limit")
                ->orWhereColumn("usage_count", "<", "usage_limit"))
            ->latest()
            ->limit(3)
            ->get();

        // Only show promo items whose product is still visible (soft-deleted /
        // inactive products are dropped so the card never crashes).
        $promotions = Promotion::valid()
            ->with(["items" => fn ($q) => $q->whereHas("product", fn ($p) => $p->visible())->with("product")])
            ->latest()
            ->limit(6)
            ->get()
            ->filter(fn ($promo) => $promo->items->isNotEmpty())
            ->values();

        $approvedReviews = ProductReview::where("is_approved", true);

        $stats = [
            "products" => Product::visible()->count(),
            "customers" => Customer::where("is_active", true)->count(),
            "reviews" => (clone $approvedReviews)->count(),
            "rating" => (float) ((clone $approvedReviews)->avg("rating") ?? 0),
        ];

        return view(
            "livewire.customer.home",
            compact(
                "categories",
                "featuredProducts",
                "heroProducts",
                "newProducts",
                "reviews",
                "vouchers",
                "promotions",
                "stats",
            ),
        );
    }
}

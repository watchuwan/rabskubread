<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ProductReviews\Pages\EditProductReview;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $this->product = Product::factory()->create(['rating_average' => 0, 'review_count' => 0]);
    }

    private function review(int $rating, bool $approved = false): ProductReview
    {
        return ProductReview::create([
            'product_id' => $this->product->id,
            'customer_id' => Customer::factory()->create()->id,
            'rating' => $rating,
            'review' => 'Enak',
            'is_approved' => $approved,
        ]);
    }

    public function test_approving_via_admin_form_updates_product_rating(): void
    {
        $review = $this->review(4);

        Livewire::test(EditProductReview::class, ['record' => $review->getRouteKey()])
            ->fillForm(['is_approved' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->product->refresh();
        $this->assertEquals(4.0, (float) $this->product->rating_average);
        $this->assertSame(1, $this->product->review_count);
        $this->assertNotNull($review->fresh()->approved_at);
    }

    public function test_unapproving_via_admin_form_removes_review_from_rating(): void
    {
        $review = $this->review(5, approved: true);
        $this->product->updateRating();

        Livewire::test(EditProductReview::class, ['record' => $review->getRouteKey()])
            ->fillForm(['is_approved' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->product->refresh();
        $this->assertSame(0, $this->product->review_count);
        $this->assertNull($review->fresh()->approved_at);
    }

    public function test_changing_rating_of_approved_review_recalculates(): void
    {
        $review = $this->review(5, approved: true);

        $review->update(['rating' => 3]);

        $this->assertEquals(3.0, (float) $this->product->fresh()->rating_average);
    }

    public function test_deleting_approved_review_recalculates(): void
    {
        $this->review(5, approved: true);
        $review = $this->review(1, approved: true);

        $review->delete();

        $this->product->refresh();
        $this->assertSame(1, $this->product->review_count);
        $this->assertEquals(5.0, (float) $this->product->rating_average);
    }
}

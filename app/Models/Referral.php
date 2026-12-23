<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = [
        'referrer_id',
        'referred_id',
        'reward_points',
        'is_rewarded',
        'rewarded_at',
    ];

    protected $casts = [
        'reward_points' => 'integer',
        'is_rewarded' => 'boolean',
        'rewarded_at' => 'datetime',
    ];

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referrer_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referred_id');
    }

    public static function rewardPoints(): int
    {
        return (int) config('shop.referral_reward_points', 100);
    }

    /**
     * Reward the referrer when the referred customer completes their FIRST order.
     * Safe to call multiple times (idempotent) and from Order model events
     * (both "updating" and "updated"): other completed orders are counted excluding this one.
     */
    public static function rewardFor(Order $order): void
    {
        if ($order->status !== Order::STATUS_COMPLETED || ! $order->customer_id) {
            return;
        }

        $referral = static::where('referred_id', $order->customer_id)
            ->where('is_rewarded', false)
            ->first();

        if (! $referral) {
            return;
        }

        $hasEarlierCompletedOrder = Order::where('customer_id', $order->customer_id)
            ->where('status', Order::STATUS_COMPLETED)
            ->when($order->exists, fn ($q) => $q->where('id', '!=', $order->id))
            ->exists();

        if ($hasEarlierCompletedOrder) {
            return;
        }

        $referral->giveReward(static::rewardPoints());
    }

    public function giveReward(?int $points = null): void
    {
        $points ??= static::rewardPoints();

        DB::transaction(function () use ($points) {
            // Re-read with a row lock so concurrent calls cannot reward twice.
            $fresh = static::whereKey($this->getKey())->lockForUpdate()->first();

            if (! $fresh || $fresh->is_rewarded || ! $fresh->referrer_id) {
                return;
            }

            $referredName = $fresh->referred?->name ?? 'pelanggan';

            LoyaltyPoint::earn(
                $fresh->referrer_id,
                $points,
                'referral_reward',
                "Bonus referral: {$referredName} menyelesaikan pesanan pertama",
                $fresh->id
            );

            $fresh->update([
                'reward_points' => $points,
                'is_rewarded' => true,
                'rewarded_at' => now(),
            ]);

            $this->setRawAttributes($fresh->getAttributes(), true);
        });
    }
}

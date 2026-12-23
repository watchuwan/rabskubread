<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Models\User;
use App\Http\Middleware\CustomerActivity;
use App\Http\Middleware\SetLocale\SetLocale;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mode testing: alihkan semua email ke satu alamat (config mail.redirect_to).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, function (\Illuminate\Mail\Events\MessageSending $event): void {
            \App\Support\MailRedirect::apply($event->message);
        });

        // Catat setiap email yang diterima server SMTP (memudahkan cek pengiriman Mailtrap).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSent::class, function (\Illuminate\Mail\Events\MessageSent $event): void {
            if (in_array(config('mail.default'), ['log', 'array'], true)) {
                return;
            }

            \Illuminate\Support\Facades\Log::info('Email terkirim', [
                'to' => collect($event->message->getTo())->map(fn ($a) => $a->getAddress())->implode(', '),
                'original_to' => $event->message->getHeaders()->get(\App\Support\MailRedirect::HEADER)?->getBodyAsString(),
                'subject' => $event->message->getSubject(),
                'mailer' => config('mail.default'),
            ]);
        });

        // `settings` is shared with every view (cached) by ViewServiceProvider.

        // Re-apply these on Livewire update requests (they only run when the
        // original page route had them), so e.g. validation messages keep the
        // session locale instead of falling back to English.
        Livewire::addPersistentMiddleware([
            CustomerActivity::class,
            SetLocale::class,
        ]);

        // Define Gates for Order
        Gate::define('manage-orders', function (User $user) {
            return $user->hasRole(['super_admin', 'admin_staff']);
        });

        Gate::define('view-order', function (User $user, Order $order) {
            return $user->hasRole(['super_admin', 'admin_staff']) || $order->customer_id === $user->customer?->id;
        });

        Gate::define('update-order', function (User $user, Order $order) {
            return $user->hasRole(['super_admin', 'admin_staff']);
        });

        Gate::define('delete-order', function (User $user, Order $order) {
            return $user->hasRole(['super_admin']);
        });

        // Define Gates for Product
        Gate::define('manage-products', function (User $user) {
            return $user->hasRole(['super_admin', 'admin_staff']);
        });

        Gate::define('view-product', function (User $user, Product $product) {
            return true; // All authenticated users can view products
        });

        Gate::define('update-product', function (User $user, Product $product) {
            return $user->hasRole(['super_admin', 'admin_staff']);
        });

        Gate::define('delete-product', function (User $user, Product $product) {
            return $user->hasRole(['super_admin']);
        });

        // Define Gates for Customer
        Gate::define('manage-customers', function (User $user) {
            return $user->hasRole(['super_admin', 'admin_staff']);
        });

        Gate::define('view-customer', function (User $user, Customer $customer) {
            return $user->hasRole(['super_admin', 'admin_staff']) || $customer->id === $user->customer?->id;
        });

        Gate::define('update-customer', function (User $user, Customer $customer) {
            return $user->hasRole(['super_admin', 'admin_staff']) || $customer->id === $user->customer?->id;
        });

        Gate::define('delete-customer', function (User $user, Customer $customer) {
            return $user->hasRole(['super_admin']);
        });

        // Define Gates for User Management
        Gate::define('manage-users', function (User $user) {
            return $user->hasRole(['super_admin']);
        });

        Gate::define('view-user', function (User $user, User $targetUser) {
            return $user->hasRole(['super_admin', 'admin_staff']) || $user->id === $targetUser->id;
        });

        Gate::define('update-user', function (User $user, User $targetUser) {
            return $user->hasRole(['super_admin']) || ($user->hasRole('admin_staff') && $user->id === $targetUser->id);
        });

        Gate::define('delete-user', function (User $user, User $targetUser) {
            return $user->hasRole(['super_admin']) && $user->id !== $targetUser->id; // Cannot delete self
        });

        // Define Gates for Reports
        Gate::define('view-reports', function (User $user) {
            return $user->hasRole(['super_admin', 'admin_staff']);
        });

        // Define Gates for Settings
        Gate::define('manage-settings', function (User $user) {
            return $user->hasRole(['super_admin']);
        });
    }
}

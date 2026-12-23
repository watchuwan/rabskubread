<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;
use Throwable;

/**
 * Smoke test: every admin table's global search and every filter must run without
 * a database error (PostgreSQL rejects LIKE on numeric/json columns, bad filter SQL, etc.).
 */
class TableSearchAndFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @return array<string, class-string> */
    private function listPages(): array
    {
        $pages = [];
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $index = $resource::getPages()['index'] ?? null;
            $class = $index?->getPage();
            if ($class && (is_subclass_of($class, ListRecords::class) || is_subclass_of($class, ManageRecords::class))) {
                $pages[class_basename($resource)] = $class;
            }
        }

        return $pages;
    }

    /** Run in a savepoint so one SQL error doesn't poison the rest of the test transaction. */
    private function attempt(callable $fn): ?string
    {
        DB::beginTransaction();
        try {
            $fn();

            return null;
        } catch (Throwable $e) {
            $message = $e->getMessage();
            if (preg_match('/SQLSTATE\[\w+\][^(]*/', $message, $m)) {
                $message = trim($m[0]) . (preg_match('/SQL: ([^)]*)/', $message, $q) ? ' | SQL: ' . substr($q[1], 0, 220) : '');
            }

            return strtok($message, "\n");
        } finally {
            DB::rollBack();
        }
    }

    public function test_every_admin_table_search_and_filter_runs(): void
    {
        $pages = $this->listPages();
        $this->assertNotEmpty($pages);

        $failures = [];

        foreach ($pages as $resource => $page) {
            foreach (['roti', '123', '2026-12'] as $term) {
                if ($error = $this->attempt(fn () => Livewire::test($page)->searchTable($term)->assertOk())) {
                    $failures[] = "{$resource} search '{$term}': {$error}";
                }
            }

            $filters = Livewire::test($page)->instance()->getTable()->getFilters();

            foreach ($filters as $name => $filter) {
                $values = match (true) {
                    $filter instanceof TrashedFilter => [true, false],
                    $filter instanceof TernaryFilter => [true, false],
                    $filter instanceof SelectFilter => array_slice(array_keys($filter->getOptions()), 0, 3) ?: ['1'],
                    default => [null],
                };

                foreach ($values as $value) {
                    $error = $this->attempt(function () use ($page, $name, $value) {
                        $component = Livewire::test($page);
                        $value === null ? $component->filterTable($name) : $component->filterTable($name, $value);
                        $component->assertOk();
                    });
                    if ($error) {
                        $failures[] = "{$resource} filter '{$name}'=" . var_export($value, true) . ": {$error}";
                    }
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_email_verified_filter_returns_the_right_customers(): void
    {
        $verified = \App\Models\Customer::factory()->create();
        $unverified = \App\Models\Customer::factory()->unverified()->create();

        Livewire::test(\App\Filament\Resources\Customers\Pages\ListCustomers::class)
            ->filterTable('email_verified_at', true)
            ->assertCanSeeTableRecords([$verified])
            ->assertCanNotSeeTableRecords([$unverified])
            ->filterTable('email_verified_at', false)
            ->assertCanSeeTableRecords([$unverified])
            ->assertCanNotSeeTableRecords([$verified]);
    }

    public function test_product_search_and_stock_filter_return_the_right_products(): void
    {
        $croissant = \App\Models\Product::factory()->create(['name' => 'Croissant Butter', 'stock' => 0]);
        $donat = \App\Models\Product::factory()->create(['name' => 'Donat Coklat', 'stock' => 20]);

        Livewire::test(\App\Filament\Resources\Products\Pages\ListProducts::class)
            ->searchTable('croissant')
            ->assertCanSeeTableRecords([$croissant])
            ->assertCanNotSeeTableRecords([$donat])
            ->searchTable('')
            ->filterTable('status', 'out_of_stock')
            ->assertCanSeeTableRecords([$croissant])
            ->assertCanNotSeeTableRecords([$donat])
            ->filterTable('status', 'in_stock')
            ->assertCanSeeTableRecords([$donat])
            ->assertCanNotSeeTableRecords([$croissant]);
    }
}

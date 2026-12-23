<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('icon')
                    ->collection('icon')
                    ->label(__('filament.category.image'))
                    ->circular(),
                TextColumn::make('name')
                    ->label(__('filament.category.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('description')
                    ->label(__('filament.category.description'))
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('parent.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('filament.category.parent')),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->label(__('filament.category.products'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('filament.common.active')),
                TextColumn::make('sort_order')
                    ->label(__('filament.category.sort_order'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('filament.common.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('parent')
                    ->relationship('parent', 'name')
                    ->label(__('filament.category.parent')),
                TernaryFilter::make('is_active')
                    ->label(__('filament.common.active')),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(__('filament.common.edit')),
                static::guardDeleteAction(DeleteAction::make()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('filament.common.delete'))
                        ->action(function (Collection $records): void {
                            static::bulkDeleteCategories($records);
                        }),
                ]),
            ]);
    }

    /**
     * Block deleting a category that still owns products (incl. soft-deleted ones).
     */
    public static function guardDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action->before(function (Category $record, DeleteAction $action): void {
            if ($record->hasProducts()) {
                static::notifyHasProducts([$record->name]);
                $action->cancel();
            }
        });
    }

    public static function bulkDeleteCategories(Collection $records): void
    {
        $blocked = [];
        $deleted = 0;

        foreach ($records as $category) {
            if ($category->hasProducts()) {
                $blocked[] = $category->name;

                continue;
            }

            $category->delete() ? $deleted++ : $blocked[] = $category->name;
        }

        if ($blocked !== []) {
            static::notifyHasProducts($blocked);
        }

        if ($deleted > 0) {
            Notification::make()
                ->success()
                ->title(__('filament-actions::delete.multiple.notifications.deleted.title'))
                ->send();
        }
    }

    protected static function notifyHasProducts(array $names): void
    {
        Notification::make()
            ->danger()
            ->title(__('filament.category.has_products'))
            ->body(__('filament.category.has_products_body', ['names' => implode(', ', $names)]))
            ->persistent()
            ->send();
    }
}

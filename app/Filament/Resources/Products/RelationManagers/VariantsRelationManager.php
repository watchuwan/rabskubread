<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Varian produk (ukuran/berat). Stok produk induk otomatis = total stok varian;
 * setiap perubahan tercatat di riwayat stok (lihat ProductVariant::booted()).
 */
class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Varian';

    protected static ?string $modelLabel = 'varian';

    public function form(Schema $schema): Schema
    {
        /** @var Product $product */
        $product = $this->getOwnerRecord();

        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Varian')
                    ->placeholder('Diameter 20 cm / Toples 500 g')
                    ->required()
                    ->maxLength(100),
                TextInput::make('sku')
                    ->label('SKU')
                    ->required()
                    ->maxLength(50)
                    ->unique(ProductVariant::class, 'sku', ignoreRecord: true),
                TextInput::make('price_adjustment')
                    ->label('Selisih Harga')
                    ->helperText(fn (): string => 'Harga varian = Rp ' . number_format((float) $product->price, 0, ',', '.') . ' + selisih ini.')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required()
                    ->minValue(fn (): float => -1 * ((float) $product->price - 1)),
                TextInput::make('stock')
                    ->label('Stok')
                    ->integer()
                    ->minValue(0)
                    ->required()
                    // Varian pertama: stok produk yang sudah ada dipindahkan ke varian ini.
                    ->default(fn (): int => $product->variants()->exists() ? 0 : (int) $product->stock)
                    ->helperText(fn (): ?string => $product->variants()->exists() || $product->stock < 1
                        ? null
                        : "Varian pertama: stok produk saat ini ({$product->stock}) dipindahkan ke varian ini."),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Varian')->searchable(),
                TextColumn::make('sku')->label('SKU')->searchable()->toggleable(),
                TextColumn::make('final_price')
                    ->label('Harga')
                    ->state(fn (ProductVariant $record): float => (float) $this->getOwnerRecord()->price + (float) $record->price_adjustment)
                    ->money('IDR', locale: 'id'),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->color(fn (int $state): string => $state < 1 ? 'danger' : ($state <= 5 ? 'warning' : 'success')),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            // Stok produk induk berubah setelah aksi varian; muat ulang form induk.
            ->recordAction(null);
    }

    public static function canViewForRecord(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): bool
    {
        return ! $ownerRecord->trashed();
    }
}

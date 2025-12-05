<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Components\TextInput;
use App\Filament\Resources\FileExtensionResource\Pages;
use App\Models\FileExtension;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
class FileExtensionResource extends Resource
{
    protected static ?string $model = FileExtension::class;
    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';
    public static function getNavigationGroup(): ?string
    {
        return __("Site Settings");
    }
    public static function getNavigationLabel(): string
    {
        return __("File Extensions");
    }
    public static function getModelLabel(): string
    {
        return __("File Extension");
    }
    public static function getPluralLabel(): ?string
    {
        return __("File Extensions");
    }
    public static function getPluralModelLabel(): string
    {
        return __("File Extensions");
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(3)->schema([
                    Forms\Components\Grid::make()->schema([
                        Forms\Components\Section::make()->schema([
                            TextInput::make('name')
                                ->label(__("Name"))
                                ->required()
                                ->unique(ignoreRecord: true),
                            TextInput::make('extension')
                                ->required()
                                ->label(__("Extension"))
                                ->unique(ignoreRecord: true)
                        ])
                    ])->columnSpan(2),
                    Forms\Components\Grid::make(1)->schema([
                    ])->columnSpan(1),
                ])
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__("Name")),
                Tables\Columns\TextColumn::make('extension')
                    ->label(__("Extension")),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__("Created at"))
                    ->date()
            ])
            ->filters([
            ])
            ->actions([
                Tables\Actions\EditAction::make()
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                ]),
            ]);
    }
    public static function getRelations(): array
    {
        return [
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\FileExtensionResource\Pages\ListFileExtensions::route('/'),
            'create' => \App\Filament\Admin\Resources\FileExtensionResource\Pages\CreateFileExtension::route('/create'),
            'edit' => \App\Filament\Admin\Resources\FileExtensionResource\Pages\EditFileExtension::route('/{record}/edit'),
        ];
    }
}

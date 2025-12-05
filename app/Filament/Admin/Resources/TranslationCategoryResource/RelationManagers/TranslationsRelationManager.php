<?php
namespace App\Filament\Admin\Resources\TranslationCategoryResource\RelationManagers;
use App\Filament\Components\TextInput;
use CactusGalaxy\FilamentAstrotomic\Forms\Components\TranslatableTabs;
use CactusGalaxy\FilamentAstrotomic\Resources\RelationManagers\Concerns\TranslatableRelationManager;
use CactusGalaxy\FilamentAstrotomic\TranslatableTab;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
class TranslationsRelationManager extends RelationManager
{
    use TranslatableRelationManager;
    protected static string $relationship = 'translations';
    
    protected function configureCreateAction(Tables\Actions\CreateAction $action): void
    {
        parent::configureCreateAction($action);
        // Force modal and prevent any URL redirects
        $action->modal()
            ->modalWidth('2xl')
            ->successRedirectUrl(null);
        
        // Use after hook to ensure URL is always null
        $action->after(function () {
            // This ensures no redirect happens
        });
    }
    
    protected function configureEditAction(Tables\Actions\EditAction $action): void
    {
        parent::configureEditAction($action);
        // Force modal and prevent any URL redirects
        // Use a closure that always returns null to prevent URL generation
        $action->url(fn () => null)
            ->modal()
            ->modalWidth('2xl')
            ->successRedirectUrl(null)
            ->extraAttributes(['data-no-redirect' => true]);
    }
    
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make()->schema([
                    Forms\Components\Section::make()->schema([
                        TextInput::make("key")
                            ->label(__("Key"))
                            ->required(),
                        TranslatableTabs::make()
                            ->localeTabSchema(fn (TranslatableTab $tab) => [
                                TextInput::make($tab->makeName('content'))
                                    ->label(__("Translation"))
                            ])
                    ])->columnSpan(2)
                ])
            ]);
    }
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('key')
            ->columns([
                Tables\Columns\TextColumn::make('key')
                    ->label(__("key"))
                    ->searchable(),
            ])
            ->filters([
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['translation_category_id'] = $this->ownerRecord->id;
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->url(null)
                    ->extraAttributes(['data-no-redirect' => true]),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}

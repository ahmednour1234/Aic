<?php
namespace App\Filament\Admin\Resources;
use App\Filament\Resources\FormResource\Pages;
use App\Models\Form;
use Filament\Forms;
use Filament\Forms\Form as FormComponent;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class FormResource extends Resource
{
    protected static ?string $model = Form::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Form Management';
    public static function getNavigationGroup(): string
    {
        return __('Form Management');
    }
    protected static ?int $navigationSort = 1;
    public static function form(FormComponent $form): FormComponent
    {
        $availableLocales = config('translation-manager.available_locales', []);
        $tabs = [];
        foreach ($availableLocales as $localeData) {
            $locale = $localeData['code'];
            $localeName = $localeData['name'];
            $tabs[] = Forms\Components\Tabs\Tab::make($localeName)
                ->schema([
                    Forms\Components\TextInput::make("title.{$locale}")
                        ->label(__("Form Title ({$localeName})"))
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Textarea::make("description.{$locale}")
                        ->label(__("Form Description ({$localeName})"))
                        ->rows(3),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('Active'))
                        ->default(true),
                    Forms\Components\Toggle::make('show_scores_in_client_view')
                        ->label(__('Show Number-Range Scores in Client View'))
                        ->helperText(__('When enabled, clients will be able to see the scores for number-range fields'))
                        ->default(false),
                    Forms\Components\Toggle::make('show_section_field_scores_in_client_view')
                        ->label(__('Show Section & Field Deductions in Client View'))
                        ->helperText(__('When enabled, clients will see field deduction badges (D: XX%)'))
                        ->default(false),
                ]);
        }
        return $form
            ->schema([
                Forms\Components\Tabs::make('Form Information')
                    ->tabs($tabs)
                    ->columnSpanFull(),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->getStateUsing(function ($record){
                        $title = $record->title;
                        if (is_string($title)) {
                            $title = json_decode($title, true) ?? [];
                        }
                        if (!is_array($title)) {
                            return __('Untitled Form');
                        }
                        return $title[app()->getLocale()] ?? $title['en'] ?? __('Untitled Form');
                    })
                    ->label(__('Form Title'))
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('sections_count')
                    ->label(__('Sections'))
                    ->counts('sections', fn ($query) => $query->whereNull('parent_section_id'))
                    ->sortable()
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('fields_count')
                    ->label(__('Fields'))
                    ->getStateUsing(function ($record) {
                        // Sections are already eager loaded from getEloquentQuery
                        $totalFields = 0;
                        foreach ($record->sections as $section) {
                            $totalFields += $section->fields->count();
                            foreach ($section->subsections as $subsection) {
                                $totalFields += $subsection->fields->count();
                            }
                        }
                        return $totalFields;
                    })
                    ->badge()
                    ->color('success'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('Status'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
                Tables\Columns\TextColumn::make('created_by')
                    ->label(__('Created By'))
                    ->getStateUsing(fn ($record) => $record->createdBy->name ?? 'Unknown')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('Active Status')),
            ])
            ->actions([
                Tables\Actions\Action::make('duplicate')
                    ->label(__('Duplicate'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('success')
                    ->size('sm')
                    ->action(function (Form $record) {
                        // Eager load all relationships before duplication
                        $record->load(['sections' => function($query) {
                            $query->whereNull('parent_section_id')
                                ->with(['fields', 'subsections.fields']);
                        }]);
                        
                        $newForm = $record->replicate(['sections_count']);
                        $newForm->title = $record->title;
                        $newForm->save();
                        foreach ($record->sections->whereNull('parent_section_id') as $section) {
                            $newSection = $section->replicate();
                            $newSection->form_id = $newForm->id;
                            $newSection->title = $section->title;
                            $newSection->save();
                            foreach ($section->fields as $field) {
                                $newField = $field->replicate();
                                $newField->form_section_id = $newSection->id;
                                $newField->save();
                            }
                            foreach ($section->subsections as $subsection) {
                                $newSubsection = $subsection->replicate();
                                $newSubsection->form_id = $newForm->id;
                                $newSubsection->parent_section_id = $newSection->id;
                                $newSubsection->title = $subsection->title;
                                $newSubsection->save();
                                foreach ($subsection->fields as $field) {
                                    $newField = $field->replicate();
                                    $newField->form_section_id = $newSubsection->id;
                                    $newField->save();
                                }
                            }
                        }
                        \Filament\Notifications\Notification::make()
                            ->title('Form duplicated successfully')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
    public static function getRelations(): array
    {
        return [
        ];
    }
    public static function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Resources\FormResource\Widgets\FormStatsWidget::class,
        ];
    }
    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\FormResource\Pages\ListForms::route('/'),
            'create' => \App\Filament\Admin\Resources\FormResource\Pages\CreateFormBuilder::route('/create'),
            'edit' => \App\Filament\Admin\Resources\FormResource\Pages\EditFormBuilder::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['createdBy', 'sections.fields', 'sections.subsections.fields']);
    }
}

<?php

namespace App\Filament\App\Resources\Positions;

use App\Filament\App\Resources\Positions\Pages\ManagePositions;
use App\Models\Position;
use App\Traits\ScopesTenantResource;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\utils\Regex;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class PositionResource extends Resource
{
    use ScopesTenantResource;

    protected static ?string $model = Position::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return traduct('navigation.business');
    }

    public static function getModelLabel(): string
    {
        return traductModel('position');
    }

    public static function getPluralModelLabel(): string
    {
        return traductModel('position', plural: true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->default(null)
                    ->label(traduct("fields.department")),
                TextInput::make('name')
                    ->trim()
                    ->required()
                    ->regex(Regex::PHRASE)
                    ->maxLength(150)
                    ->label(traduct("fields.position_name")),
                Textarea::make('description')
                    ->trim()
                    ->default(null)
                    ->columnSpanFull()
                    ->maxLength(65535)
                    ->label(traduct("fields.description")),
                TextInput::make('prefix')
                    ->trim()
                    ->label(traduct('fields.code_prefix'))
                    ->maxLength(25)
                    ->alphaDash()
                    ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                    ->helperText(traduct('fields.code_prefix_helper')),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()
                    ->label(traductModel('position'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(traduct("sections.general"))
                            ->icon(Heroicon::OutlinedBriefcase)
                            ->schema([
                                TextEntry::make('name')
                                    ->label(traduct("fields.position_name")),
                                TextEntry::make('department.name')
                                    ->placeholder(__('empty.department'))
                                    ->label(traduct("fields.department")),
                                TextEntry::make('description')
                                    ->placeholder(__('empty.description'))
                                    ->label(traduct("fields.description"))
                                    ->columnSpanFull(),
                            ]),

                        Tab::make(traduct("sections.audit"))
                            ->icon(Heroicon::OutlinedClock)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct("fields.created_at")),
                                TextEntry::make('updated_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct("fields.updated_at")),
                                TextEntry::make('deleted_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->visible(fn(Position $record): bool => $record->trashed())
                                    ->label(traduct("fields.deleted_at")),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('department.name')
                    ->searchable()
                    ->label(traduct("fields.department")),
                TextColumn::make('name')
                    ->searchable()
                    ->label(traduct("fields.position_name")),
                TextColumn::make('created_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(traduct("fields.created_at")),
                TextColumn::make('updated_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(traduct("fields.updated_at")),
                TextColumn::make('deleted_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(traduct("fields.deleted_at")),
            ])
            ->stackedOnMobile()
            ->recordClasses(fn(Position $record) => $record->trashed() ? 'is-trashed' : null)
            ->filters([
                TrashedFilter::make()
                    ->native(false),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->label(__('actions.soft_delete'))
                    ->modalHeading(__('modals.trash.heading'))
                    ->modalDescription(__('modals.trash.description'))
                    ->icon('heroicon-m-archive-box'),

                RestoreAction::make()
                    ->label(__('actions.restore'))
                    ->modalHeading(__('modals.restore.heading'))
                    ->modalDescription(__('modals.restore.description'))
                    ->color('info'),

                ForceDeleteAction::make()
                    ->label(__('actions.delete'))
                    ->modalHeading(__('modals.force_delete.heading'))
                    ->modalDescription(__('modals.force_delete.description'))
                    ->color('danger'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading(__('modals.bulk.trash.heading'))
                        ->modalDescription(__('modals.bulk.trash.description')),

                    RestoreBulkAction::make()
                        ->modalHeading(__('modals.bulk.restore.heading'))
                        ->modalDescription(__('modals.bulk.restore.description')),

                    ForceDeleteBulkAction::make()
                        ->modalHeading(__('modals.bulk.force_delete.heading'))
                        ->modalDescription(__('modals.bulk.force_delete.description')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePositions::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}

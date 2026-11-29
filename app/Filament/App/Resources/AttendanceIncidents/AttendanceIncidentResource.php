<?php

namespace App\Filament\App\Resources\AttendanceIncidents;

use App\Filament\App\Resources\AttendanceIncidents\Pages\ManageAttendanceIncidents;
use App\Models\AttendanceIncident;
use App\Models\AttendanceSession;
use App\Models\Employee;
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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\utils\Regex;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class AttendanceIncidentResource extends Resource
{
    use ScopesTenantResource;

    protected static ?string $model = AttendanceIncident::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static bool $shouldRegisterGlobalSearch = false;
    protected static ?string $recordTitleAttribute = 'id';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return traduct('navigation.attendance');
    }

    public static function getModelLabel(): string
    {
        return traductModel('attendance_incident');
    }

    public static function getPluralModelLabel(): string
    {
        return traductModel('attendance_incident', plural: true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'id')
                    ->getOptionLabelFromRecordUsing(fn(Employee $record): string => "{$record->first_name} {$record->last_name}")
                    ->searchable(['first_name', 'last_name']) // Permite buscar por cualquiera de los tres campos
                    ->preload()
                    ->live() // necesario para que el segundo Select reaccione a este cambio
                    ->afterStateUpdated(fn(Set $set) => $set('attendance_session_id', null))
                    ->required()
                    ->label(traduct('fields.employee')),
                Select::make('attendance_session_id')
                    ->relationship(
                        'attendanceSession',
                        'id',
                        modifyQueryUsing: fn(Builder $query, Get $get) => $query
                            ->when($get('employee_id'), fn($query, $employeeId) => $query->where('employee_id', $employeeId))
                    )
                    ->getOptionLabelFromRecordUsing(fn(AttendanceSession $record): string => "{$record->attendance_date}")
                    ->preload()
                    ->required()
                    ->label(traductModel("attendance_session")),
                Select::make('incident_type')
                    ->options([
                        'late' => traduct('fields.incident_late'),
                        'absence' => traduct('fields.incident_absence'),
                        'early_leave' => traduct('fields.incident_early_leave'),
                        'missing_check_in' => traduct('fields.incident_missing_check_in'),
                        'missing_check_out' => traduct('fields.incident_missing_check_out'),
                        'manual' => traduct('fields.incident_manual'),
                    ])
                    ->required()
                    ->label(traduct("fields.incident_type")),
                DatePicker::make('incident_date')
                    ->required()
                    ->label(traduct("fields.incident_date"))
                    ->displayFormat('d/m/Y')
                    ->native(false),
                Textarea::make('description')
                    ->trim()
                    ->default(null)
                    ->columnSpanFull()
                    ->label(traduct("fields.description")),
                Select::make('status')
                    ->options([
                        'pending' => traduct('status.pending'),
                        'justified' => traduct('status.justified'),
                        'approved' => traduct('status.approved'),
                        'rejected' => traduct('status.rejected'),
                        'cancelled' => traduct('status.cancelled'),
                    ])
                    ->default('pending')
                    ->required()
                    ->label(traduct("fields.status")),
                Select::make('resolved_by')
                    ->relationship('resolver', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null)
                    ->label(traduct("fields.resolved_by")),
                DateTimePicker::make('resolved_at')
                    ->label(traduct("fields.resolved_at"))
                    ->displayFormat('d/m/Y')
                    ->native(false),
                Textarea::make('resolution_notes')
                    ->trim()
                    ->default(null)
                    ->columnSpanFull()
                    ->label(traduct("fields.resolution_notes")),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()
                    ->label(traductModel('attendance_incident'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(traduct('sections.general'))
                            ->icon(Heroicon::OutlinedExclamationTriangle)
                            ->schema([
                                TextEntry::make('tenant.name')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct('fields.tenant')),
                                TextEntry::make('employee.id')
                                    ->placeholder(__('empty.employee'))
                                    ->label(traduct('fields.employee')),
                                TextEntry::make('attendanceSession.id')
                                    ->placeholder(__('empty.attendance_session'))
                                    ->label(traductModel('attendance_session')),
                                TextEntry::make('incident_type')
                                    ->label(traduct('fields.incident_type'))
                                    ->badge()
                                    ->formatStateUsing(fn(string $state): string => match ($state) {
                                        'late'              => traduct('fields.incident_late'),
                                        'absence'           => traduct('fields.incident_absence'),
                                        'early_leave'       => traduct('fields.incident_early_leave'),
                                        'missing_check_in'  => traduct('fields.incident_missing_check_in'),
                                        'missing_check_out' => traduct('fields.incident_missing_check_out'),
                                        'manual'            => traduct('fields.incident_manual'),
                                        default             => $state,
                                    })
                                    ->color(fn(string $state): string => match ($state) {
                                        'late', 'early_leave'                              => 'warning',
                                        'absence', 'missing_check_in', 'missing_check_out' => 'danger',
                                        'manual'                                           => 'gray',
                                        default                                            => 'gray',
                                    }),
                                TextEntry::make('incident_date')
                                    ->date('d/m/Y')
                                    ->placeholder(__('empty.date'))
                                    ->label(traduct('fields.incident_date')),
                                TextEntry::make('description')
                                    ->placeholder(__('empty.description'))
                                    ->label(traduct('fields.description'))
                                    ->columnSpanFull(),
                            ]),

                        Tab::make(traduct('sections.resolution'))
                            ->icon(Heroicon::OutlinedCheckBadge)
                            ->schema([
                                TextEntry::make('status')
                                    ->label(traduct('fields.status'))
                                    ->badge()
                                    ->formatStateUsing(fn(string $state): string => match ($state) {
                                        'pending'   => traduct('status.pending'),
                                        'justified' => traduct('status.justified'),
                                        'approved'  => traduct('status.approved'),
                                        'rejected'  => traduct('status.rejected'),
                                        'cancelled' => traduct('status.cancelled'),
                                        default     => $state,
                                    })
                                    ->color(fn(string $state): string => match ($state) {
                                        'pending'               => 'warning',
                                        'justified', 'approved' => 'success',
                                        'rejected'              => 'danger',
                                        'cancelled'             => 'gray',
                                        default                 => 'gray',
                                    }),
                                TextEntry::make('resolved_by')
                                    ->numeric()
                                    ->placeholder(__('empty.resolved_by'))
                                    ->label(traduct('fields.resolved_by')),
                                TextEntry::make('resolved_at')
                                    ->dateTime('d/m/Y')
                                    ->placeholder(__('empty.resolved_at'))
                                    ->label(traduct('fields.resolved_at')),
                                TextEntry::make('resolution_notes')
                                    ->placeholder(__('empty.resolution_notes'))
                                    ->label(traduct('fields.resolution_notes'))
                                    ->columnSpanFull(),
                            ]),

                        Tab::make(traduct('sections.audit'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct('fields.created_at')),
                                TextEntry::make('updated_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct('fields.updated_at')),
                                TextEntry::make('deleted_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->visible(fn(AttendanceIncident $record): bool => $record->trashed())
                                    ->label(traduct('fields.deleted_at')),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('employee_full_name')
                    ->label(traduct('fields.employee'))
                    ->state(fn($record) => trim(($record->employee?->first_name ?? '') . ' ' . ($record->employee?->last_name ?? '')))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('employee', function (Builder $q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                    }),
                TextColumn::make('attendanceSession.id')
                    ->label(traduct('fields.attendance_session'))
                    ->searchable(),
                TextColumn::make('incident_type')
                    ->label(traduct('fields.incident_type'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'late' => traduct('fields.incident_late'),
                        'absence' => traduct('fields.incident_absence'),
                        'early_leave' => traduct('fields.incident_early_leave'),
                        'missing_check_in' => traduct('fields.incident_missing_check_in'),
                        'missing_check_out' => traduct('fields.incident_missing_check_out'),
                        'manual' => traduct('fields.incident_manual'),
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'late', 'early_leave' => 'warning',
                        'absence', 'missing_check_in', 'missing_check_out' => 'danger',
                        'manual' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('incident_date')
                    ->label(traduct('fields.incident_date'))
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(traduct('fields.status'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending' => traduct('status.pending'),
                        'justified' => traduct('status.justified'),
                        'approved' => traduct('status.approved'),
                        'rejected' => traduct('status.rejected'),
                        'cancelled' => traduct('status.cancelled'),
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'justified', 'approved' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('resolved_by')
                    ->label(traduct('fields.resolved_by'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('resolved_at')
                    ->label(traduct('fields.resolved_at'))
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(traduct('fields.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(traduct('fields.updated_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label(traduct('fields.deleted_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->stackedOnMobile()
            ->recordClasses(fn(AttendanceIncident $record) => $record->trashed() ? 'is-trashed' : null)
            ->defaultSort('created_at', 'desc')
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
            'index' => ManageAttendanceIncidents::route('/'),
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

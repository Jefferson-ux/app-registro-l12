<?php

namespace App\Filament\App\Resources\AttendanceSessions;

use App\Filament\App\Resources\AttendanceSessions\Pages\ManageAttendanceSessions;
use App\Models\AttendanceSession;
use App\Models\Employee;
use App\Traits\ScopesTenantResource;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class AttendanceSessionResource extends Resource
{
    use ScopesTenantResource;

    protected static ?string $model = AttendanceSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static bool $shouldRegisterGlobalSearch = false;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return traduct('navigation.attendance');
    }

    public static function getModelLabel(): string
    {
        return traductModel('attendance_session');
    }

    public static function getPluralModelLabel(): string
    {
        return traductModel('attendance_session', plural: true);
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
                    ->required()
                    ->label(traductModel('employee')),
                DatePicker::make('attendance_date')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->label(traduct("fields.attendance_date")),
                DateTimePicker::make('check_in_at')
                    ->native(false)
                    ->displayFormat('d/m/Y H:i')
                    ->label(traduct("fields.check_in_at")),
                DateTimePicker::make('check_out_at')
                    ->native(false)
                    ->displayFormat('d/m/Y H:i')
                    ->label(traduct("fields.check_out_at")),
                DateTimePicker::make('break_start_at')
                    ->native(false)
                    ->displayFormat('d/m/Y H:i')
                    ->label(traduct("fields.break_start_at")),
                DateTimePicker::make('break_end_at')
                    ->native(false)
                    ->displayFormat('d/m/Y H:i')
                    ->label(traduct("fields.break_end_at")),
                TextInput::make('scheduled_minutes')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->maxValue(100000000)
                    ->label(traduct("fields.scheduled_minutes")),
                TextInput::make('worked_minutes')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->maxValue(100000000)
                    ->label(traduct("fields.worked_minutes")),
                TextInput::make('late_minutes')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->maxValue(100000000)
                    ->label(traduct("fields.late_minutes")),
                TextInput::make('early_leave_minutes')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->maxValue(100000000)
                    ->label(traduct("fields.early_leave_minutes")),
                TextInput::make('overtime_minutes')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->maxValue(100000000)
                    ->label(traduct("fields.overtime_minutes")),
                Select::make('status')
                    ->options([
                        'present' => traductShort("status.session.present"),
                        'late' => traductShort("status.session.late"),
                        'absent' => traductShort("status.session.absent"),
                        'incomplete' => traductShort("status.session.incomplete"),
                        'holiday' => traductShort("status.session.holiday"),
                        'leave' => traductShort("status.session.leave"),
                    ])
                    ->default('present')
                    ->required()
                    ->label(traduct('fields.status')),
            ]);
    }
    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()
                    ->label(traductModel('attendance_session'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(traduct('sections.summary'))
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->schema([
                                TextEntry::make('employee.id')
                                    ->label(traductModel('employee'))
                                    ->state(fn($record): string => "{$record->employee->first_name} {$record->employee->last_name}"),
                                TextEntry::make('attendance_date')
                                    ->label(traduct('fields.attendance_date'))
                                    ->date(),
                                TextEntry::make('status')
                                    ->label(traduct('fields.status'))
                                    ->badge()
                                    ->formatStateUsing(fn(string $state): string => match ($state) {
                                        'present'    => traductShort('status.session.present'),
                                        'late'       => traductShort('status.session.late'),
                                        'absent'     => traductShort('status.session.absent'),
                                        'incomplete' => traductShort('status.session.incomplete'),
                                        'holiday'    => traductShort('status.session.holiday'),
                                        'leave'      => traductShort('status.session.leave'),
                                        default      => $state,
                                    })
                                    ->color(fn(string $state): string => match ($state) {
                                        'present'            => 'success',
                                        'late', 'incomplete' => 'warning',
                                        'absent'             => 'danger',
                                        default              => 'gray',
                                    }),
                            ]),

                        Tab::make(traduct('sections.punches'))
                            ->icon(Heroicon::OutlinedClock)
                            ->schema([
                                TextEntry::make('check_in_at')
                                    ->label(traduct('fields.check_in_at'))
                                    ->dateTime()
                                    ->placeholder(__('empty.generic')),
                                TextEntry::make('check_out_at')
                                    ->label(traduct('fields.check_out_at'))
                                    ->dateTime()
                                    ->placeholder(__('empty.generic')),
                                TextEntry::make('break_start_at')
                                    ->label(traduct('fields.break_start_at'))
                                    ->dateTime()
                                    ->placeholder(__('empty.generic')),
                                TextEntry::make('break_end_at')
                                    ->label(traduct('fields.break_end_at'))
                                    ->dateTime()
                                    ->placeholder(__('empty.generic')),
                            ]),

                        Tab::make(traduct('sections.minutes'))
                            ->icon(Heroicon::OutlinedCalculator)
                            ->schema([
                                TextEntry::make('scheduled_minutes')
                                    ->label(traduct('fields.scheduled_minutes'))
                                    ->numeric(),
                                TextEntry::make('worked_minutes')
                                    ->label(traduct('fields.worked_minutes'))
                                    ->numeric(),
                                TextEntry::make('late_minutes')
                                    ->label(traduct('fields.late_minutes'))
                                    ->numeric(),
                                TextEntry::make('early_leave_minutes')
                                    ->label(traduct('fields.early_leave_minutes'))
                                    ->numeric(),
                                TextEntry::make('overtime_minutes')
                                    ->label(traduct('fields.overtime_minutes'))
                                    ->numeric(),
                            ]),

                        Tab::make(traduct('sections.audit'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label(traduct('fields.created_at'))
                                    ->dateTime()
                                    ->placeholder(__('empty.generic')),
                                TextEntry::make('updated_at')
                                    ->label(traduct('fields.updated_at'))
                                    ->dateTime()
                                    ->placeholder(__('empty.generic')),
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
                TextColumn::make('attendance_date')
                    ->label(traduct('fields.attendance_date'))
                    ->date()
                    ->dateTime('d/m/Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(traduct('fields.status'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'present' => traductShort('status.session.present'),
                        'late' => traductShort('status.session.late'),
                        'absent' => traductShort('status.session.absent'),
                        'incomplete' => traductShort('status.session.incomplete'),
                        'holiday' => traductShort('status.session.holiday'),
                        'leave' => traductShort('status.session.leave'),
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'present' => 'success',
                        'late' => 'warning',
                        'absent' => 'danger',
                        'incomplete' => 'warning',
                        'holiday', 'leave' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('check_in_at')
                    ->label(traduct('fields.check_in_at'))
                    ->dateTime('d/m/Y h:i A')
                    ->sortable()
                    ->formatStateUsing(fn($state) => self::formatHumanTime($state)),
                TextColumn::make('check_out_at')
                    ->label(traduct('fields.check_out_at'))
                    ->dateTime('d/m/Y h:i A')
                    ->sortable()
                    ->formatStateUsing(fn($state) => self::formatHumanTime($state)),
                TextColumn::make('break_start_at')
                    ->label(traduct('fields.break_start_at'))
                    ->dateTime('d/m/Y h:i A')
                    ->formatStateUsing(fn($state) => self::formatHumanTime($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('break_end_at')
                    ->label(traduct('fields.break_end_at'))
                    ->dateTime('d/m/Y h:i A')
                    ->sortable()
                    ->formatStateUsing(fn($state) => self::formatHumanTime($state))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scheduled_minutes')
                    ->label(traduct('fields.scheduled_minutes'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('worked_minutes')
                    ->label(traduct('fields.worked_minutes'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('late_minutes')
                    ->label(traduct('fields.late_minutes'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('early_leave_minutes')
                    ->label(traduct('fields.early_leave_minutes'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('overtime_minutes')
                    ->label(traduct('fields.overtime_minutes'))
                    ->numeric()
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
            ])
            ->stackedOnMobile()
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('attendance_date_preset')
                    ->label(traduct('fields.date'))
                    ->options([
                        'today' => traduct('fields.today'),
                        'yesterday' => traduct('fields.yesterday'),
                        'last_7_days' => traduct('fields.last_7_days'),
                        'this_month' => traduct('fields.this_month'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'today' => $query->whereDate('attendance_date', today()),
                            'yesterday' => $query->whereDate('attendance_date', today()->subDay()),
                            'last_7_days' => $query
                                ->whereDate('attendance_date', '>=', today()->subDays(6))
                                ->whereDate('attendance_date', '<=', today()),
                            'this_month' => $query
                                ->whereDate('attendance_date', '>=', today()->startOfMonth())
                                ->whereDate('attendance_date', '<=', today()),
                            default => $query,
                        };
                    }),
                Filter::make('attendance_date_range')
                    ->label(traduct('fields.date_range'))
                    ->schema([
                        DatePicker::make('from')
                            ->label(traduct('fields.from'))
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('until')
                            ->label(traduct('fields.until'))
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn(Builder $query, $date): Builder => $query->whereDate('attendance_date', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn(Builder $query, $date): Builder => $query->whereDate('attendance_date', '<=', $date),
                            );
                    }),
                SelectFilter::make('status')
                    ->label(traduct('fields.status'))
                    ->options([
                        'present' => traductShort('status.session.present'),
                        'late' => traductShort('status.session.late'),
                        'absent' => traductShort('status.session.absent'),
                        'incomplete' => traductShort('status.session.incomplete'),
                        'holiday' => traductShort('status.session.holiday'),
                        'leave' => traductShort('status.session.leave'),
                    ]),
                Filter::make('employee_code_filter')
                    ->schema([
                        TextInput::make('employee_code')
                            ->trim()
                            ->label(traduct('fields.employee'))
                            ->placeholder(traduct('fields.employee_code_placeholder'))
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['employee_code'] ?? null, // <-- Usar la clave correcta del input
                            fn(Builder $query, $code): Builder => $query->whereHas('employee', function (Builder $q) use ($code) {
                                $q->where('employee_code', trim($code));
                            })
                        );
                    })
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Model $record) {
                        if ($record->incidents()->withTrashed()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title(__('messages.cannot_delete_title'))
                                ->body(__('messages.restrict_delete_body', [
                                    'entity' => traductModel('attendance_session'),
                                    'name' => $record->getKey(),
                                ]))
                                ->persistent()
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records) {
                            foreach ($records as $record) {
                                if ($record->incidents()->withTrashed()->exists()) {
                                    Notification::make()
                                        ->danger()
                                        ->title(__('messages.cannot_delete_title'))
                                        ->body(__('messages.restrict_delete_body', [
                                            'entity' => traductModel('attendance_session'),
                                            'name' => $record->getKey(),
                                        ]))
                                        ->persistent()
                                        ->send();

                                    $action->halt();
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendanceSessions::route('/'),
        ];
    }

    protected static function formatHumanTime($state): string
    {
        if (!$state) {
            return '-';
        }

        $date = \Carbon\Carbon::parse($state);
        $now = \Carbon\Carbon::now();

        $diffInSeconds = (int) $date->diffInSeconds($now);
        $diffInMinutes = (int) $date->diffInMinutes($now);
        $diffInHours = (int) $date->diffInHours($now);

        if ($diffInSeconds < 60) {
            return trans_choice('messages.relative_time.seconds_ago', $diffInSeconds, ['count' => $diffInSeconds]);
        }

        if ($diffInMinutes < 60) {
            return trans_choice('messages.relative_time.minutes_ago', $diffInMinutes, ['count' => $diffInMinutes]);
        }

        if ($diffInHours < 8) {
            return __('messages.relative_time.hours_minutes_ago', [
                'hours' => $diffInHours,
                'minutes' => $diffInMinutes % 60,
            ]);
        }

        return $date->translatedFormat('d/m/Y h:i A');
    }
}

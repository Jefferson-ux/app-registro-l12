<?php

namespace App\Filament\App\Resources\Users;

use App\Filament\App\Resources\Users\Pages\ManageUsers;
use App\Models\Role;
use App\Models\User;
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
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Spatie\Permission\PermissionRegistrar;
use UnitEnum;
use App\utils\Regex;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = 'access_control';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return traduct('navigation.access_control');
    }

    public static function getModelLabel(): string
    {
        return traductModel('user');
    }

    public static function getPluralModelLabel(): string
    {
        return traductModel('user', plural: true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->trim()
                    ->label(traduct('fields.name'))
                    ->maxLength(150)
                    ->regex(Regex::PERSON_NAME)
                    ->placeholder(traduct('fields.user_name_placeholder'))
                    ->helperText(traduct('fields.user_name_helper'))
                    ->autocomplete('name')
                    ->autocapitalize('words')
                    ->required(),
                TextInput::make('email')
                    ->trim()
                    ->label(traduct('fields.email'))
                    ->email()
                    ->maxLength(150)
                    ->unique(ignoreRecord: true)
                    ->placeholder(traduct('fields.email_placeholder'))
                    ->autocomplete('email')
                    ->required(),
                DateTimePicker::make('email_verified_at')
                    ->label(traduct('fields.email_verified_at'))
                    ->native(false)
                    ->seconds(false)
                    ->displayFormat('d/m/Y H:i')
                    ->prefixIcon(Heroicon::OutlinedCheckBadge)
                    ->placeholder(__('empty.email_verified_at'))
                    ->default(fn() => now())
                    ->disabled()
                    ->dehydrated(),
                TextInput::make('password')
                    ->revealable() // Permite mostrar/ocultar el texto con el icono de ojo
                    ->password()
                    ->minLength(8)
                    ->maxLength(255)
                    ->label(traduct('fields.password'))
                    ->dehydrated(fn(?string $state): bool => filled($state)) // No la sobrescribe si se deja vacía al editar
                    ->required(fn(string $operation): bool => $operation === 'create'), // Solo requerida al crear
                Select::make('status')
                    ->options([
                        'active' => traduct('status.active'),
                        'inactive' => traduct('status.inactive'),
                        'blocked' => traduct('status.blocked')
                    ])
                    ->default('active')
                    ->required()
                    ->label(traduct('fields.status')),
                Select::make('roles')
                    ->multiple()
                    ->options(function (?User $record): array {
                        $tenantId = $record?->tenant_id
                            ?? filament()->getTenant()?->id
                            ?? auth()->user()?->tenant_id;

                        if ($tenantId === null) {
                            return [];
                        }

                        $registrar = app(PermissionRegistrar::class);
                        $previousTeamId = $registrar->getPermissionsTeamId();

                        try {
                            $registrar->setPermissionsTeamId($tenantId);

                            return Role::query()
                                ->where('tenant_id', $tenantId)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();
                        } finally {
                            $registrar->setPermissionsTeamId($previousTeamId);
                        }
                    })
                    ->preload()
                    ->searchable()
                    ->saveRelationshipsUsing(null)
                    ->dehydrated(true)
                    ->label(traduct('fields.roles')),

            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()
                    ->label(traductModel('user'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(traduct('sections.general'))
                            ->icon(Heroicon::OutlinedUser)
                            ->schema([
                                TextEntry::make('name')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct('fields.name')),
                                TextEntry::make('email')
                                    ->placeholder(__('empty.generic'))
                                    ->label(traduct('fields.email')),
                                TextEntry::make('status')
                                    ->badge()
                                    ->label(traduct('fields.status'))
                                    ->formatStateUsing(fn(string $state): string => traduct('status.' . $state))
                                    ->color(fn(string $state): string => match ($state) {
                                        'active'   => 'success',
                                        'inactive' => 'warning',
                                        'blocked'  => 'danger',
                                        default    => 'gray',
                                    }),
                            ]),

                        Tab::make(traduct('sections.access'))
                            ->icon(Heroicon::OutlinedKey)
                            ->schema([
                                TextEntry::make('email_verified_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder(__('empty.email_verified_at'))
                                    ->label(traduct('fields.email_verified_at')),
                                TextEntry::make('last_login_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder(__('empty.last_login_at'))
                                    ->label(traduct('fields.last_login_at')),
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
                                    ->visible(fn(User $record): bool => $record->trashed())
                                    ->label(traduct('fields.deleted_at')),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([

                TextColumn::make('name')
                    ->label(traduct('fields.name'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(traduct('fields.email'))
                    ->searchable()
                    ->icon('heroicon-m-envelope'),
                TextColumn::make('email_verified_at')
                    ->label(traduct('fields.email_verified_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(traduct('fields.status'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => traduct('status.' . $state))
                    ->color(fn(string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'warning',
                        'blocked' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('last_login_at')
                    ->label(traduct('fields.last_login_at'))
                    ->dateTime('d/m/Y H:i')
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
            ->recordClasses(fn(User $record) => $record->trashed() ? 'is-trashed' : null)
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make()
                    ->native(false),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->hidden(fn($record) => method_exists($record, 'trashed') && $record->trashed())


                    ->mutateRecordDataUsing(function (array $data, User $record): array {
                        $tenantId = $record->tenant_id;
                        $registrar = app(PermissionRegistrar::class);
                        $previousTeamId = $registrar->getPermissionsTeamId();

                        try {
                            $registrar->setPermissionsTeamId($tenantId);
                            $data['roles'] = $record->roles
                                ->where('tenant_id', $tenantId)
                                ->modelKeys();
                        } finally {
                            $registrar->setPermissionsTeamId($previousTeamId);
                        }

                        return $data;
                    })
                    ->after(function ($record, array $data) {
                        static::syncTenantRoles($record, $data);
                    }),
                DeleteAction::make()
                    ->label(__('actions.archive'))
                    ->modalHeading(__('modals.trash.heading'))
                    ->modalDescription(__('modals.trash.description'))
                    ->icon('heroicon-m-archive-box'),

                RestoreAction::make()
                    ->label(__('actions.restore'))
                    ->modalHeading(__('modals.restore.heading'))
                    ->modalDescription(__('modals.restore.description'))
                    ->color('info')
                    ->icon('heroicon-m-arrow-path'),

                ForceDeleteAction::make()
                    ->label(__('actions.delete'))
                    ->modalHeading(__('modals.force_delete.heading'))
                    ->modalDescription(__('modals.force_delete.description'))
                    ->color('danger')
                    ->before(function (ForceDeleteAction $action, Model $record) {
                        if (
                            $record->resolvedAttendanceIncidents()->withTrashed()->exists() ||
                            $record->auditLogs()->exists()
                        ) {
                            Notification::make()
                                ->danger()
                                ->title(__('messages.cannot_delete_title'))
                                ->body(__('messages.restrict_delete_body', [
                                    'entity' => traductModel('user'),
                                    'name' => $record->name,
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
                        ->modalHeading(__('modals.bulk.trash.heading'))
                        ->modalDescription(__('modals.bulk.trash.description')),

                    RestoreBulkAction::make()
                        ->modalHeading(__('modals.bulk.restore.heading'))
                        ->modalDescription(__('modals.bulk.restore.description')),

                    ForceDeleteBulkAction::make()
                        ->modalHeading(__('modals.bulk.force_delete.heading'))
                        ->modalDescription(__('modals.bulk.force_delete.description'))
                        ->before(function (ForceDeleteBulkAction $action, Collection $records) {
                            foreach ($records as $record) {
                                if (
                                    $record->resolvedAttendanceIncidents()->withTrashed()->exists() ||
                                    $record->auditLogs()->exists()
                                ) {
                                    Notification::make()
                                        ->danger()
                                        ->title(__('messages.cannot_delete_title'))
                                        ->body(__('messages.restrict_delete_body', [
                                            'entity' => traductModel('user'),
                                            'name' => $record->name,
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
            'index' => ManageUsers::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function syncTenantRoles(User $user, array $data): void
    {
        $tenantId = $user->tenant_id;
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($tenantId);
            $roles = Role::query()
                ->where('tenant_id', $tenantId)
                ->whereIn('id', $data['roles'] ?? [])
                ->get();

            $user->syncRoles($roles);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }
}

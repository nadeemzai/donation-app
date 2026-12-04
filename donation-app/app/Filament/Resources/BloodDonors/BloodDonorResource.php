<?php

declare(strict_types=1);

namespace App\Filament\Resources\BloodDonors;

use App\Enums\BloodGroup;
use App\Filament\Resources\BloodDonors\Pages\CreateBloodDonor;
use App\Filament\Resources\BloodDonors\Pages\EditBloodDonor;
use App\Filament\Resources\BloodDonors\Pages\ListBloodDonors;
use App\Models\BloodDonor;
use App\Models\Donor;
use App\Models\User;
use App\Services\BloodDonorService;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Blood donor register: find donors of a blood group in a city who can give now, call them,
 * and record the contact. Health data — only roles with the "blood" permission see it, it is
 * never exported, and removing a donor deletes their entry.
 */
class BloodDonorResource extends Resource
{
    protected static ?string $model = BloodDonor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Donors';

    protected static ?string $navigationLabel = 'Blood donors';

    protected static ?string $modelLabel = 'blood donor';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Blood donor')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('donor_id')
                        ->label('Donor')
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->visibleOn('create')
                        ->getSearchResultsUsing(fn (string $search): array => Donor::query()
                            ->whereDoesntHave('bloodDonor')
                            ->whereNull('merged_into_id')
                            ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->orWhere('donor_code', 'like', "%{$search}%"))
                            ->limit(20)->get()
                            ->mapWithKeys(fn (Donor $d): array => [$d->id => trim($d->name.' · '.$d->donor_code.' · '.($d->phone ?? $d->email ?? ''), ' ·')])->all())
                        ->getOptionLabelUsing(fn (mixed $value): ?string => Donor::query()->find($value)?->name)
                        ->helperText('Search by name, phone or donor code. Add new people on the Donors screen first.')
                        ->columnSpanFull(),
                    Select::make('blood_group')->options(BloodGroup::options())->required()->native(false),
                    DatePicker::make('last_donated_on')->label('Last gave blood')->native(false)->maxDate(now())
                        ->helperText('Empty = never. They can give again 90 days later.'),
                    TextInput::make('city')->required()->maxLength(100),
                    TextInput::make('area')->maxLength(100),
                    Toggle::make('is_available')->label('Available to be called')->default(true)->inline(false),
                    Textarea::make('staff_note')->label('Staff note')->rows(2)->maxLength(1000)->columnSpanFull()
                        ->helperText('Visible to staff only — never to the donor.'),
                    TextInput::make('consent_note')->label('How did the donor agree?')->required()->maxLength(255)->visibleOn('create')
                        ->placeholder('e.g. Signed form at the blood camp, 12 Jan 2027')->columnSpanFull(),
                    Checkbox::make('consent')->label('The donor agreed to be on the register and to be contacted when blood is needed.')
                        ->accepted()->visibleOn('create')->dehydrated()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('donor.name')->label('Name')->searchable()->weight('bold')
                    ->description(fn (BloodDonor $record): ?string => $record->donor->donor_code),
                TextColumn::make('donor.phone')->label('Phone')->searchable()->copyable()->placeholder('—'),
                TextColumn::make('blood_group')->label('Group')->badge()->color('danger')->sortable(),
                TextColumn::make('city')->searchable()->sortable()
                    ->description(fn (BloodDonor $record): ?string => $record->area),
                TextColumn::make('last_donated_on')->label('Last gave')->date('d M Y')->placeholder('Never')->sortable(),
                IconColumn::make('can_give')->label('Can give now')->boolean()
                    ->state(fn (BloodDonor $record): bool => $record->is_available && $record->isEligible())
                    ->tooltip(fn (BloodDonor $record): ?string => ! $record->is_available ? 'Paused' : ($record->isEligible() ? null : 'From '.$record->eligibleFrom()?->format('d M Y'))),
                TextColumn::make('last_contacted_at')->label('Last contacted')->since()->placeholder('Never')->sortable()
                    ->description(fn (BloodDonor $record): ?string => $record->contact_count > 0 ? $record->contact_count.'×' : null),
                TextColumn::make('consent_by')->label('Joined via')->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('blood_group')->label('Blood group')->options(BloodGroup::options())->multiple(),
                Filter::make('city')
                    ->schema([TextInput::make('city')->label('City')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(filled($data['city'] ?? null), fn (Builder $q) => $q->where('city', 'like', '%'.trim((string) $data['city']).'%'))),
                Filter::make('ready')->label('Can give now (available, 90 days passed)')
                    ->query(fn (Builder $query): Builder => (new BloodDonor)->scopeReady($query)),
                TernaryFilter::make('is_available')->label('Available'),
            ])
            ->recordActions([
                self::contactAction(),
                EditAction::make(),
                self::removeAction(),
            ]);
    }

    public static function contactAction(): Action
    {
        return Action::make('contact')
            ->label('Contacted')
            ->icon(Heroicon::OutlinedPhone)
            ->color('success')
            ->visible(fn (BloodDonor $record): bool => (bool) self::currentUser()?->can('contact', $record))
            ->modalDescription(fn (BloodDonor $record): string => "Record that you asked {$record->donor->name} to give blood.")
            ->schema([
                Textarea::make('note')->label('About')->required()->rows(2)->maxLength(500)
                    ->placeholder('e.g. B+ for patient at Services Hospital — agreed to come today'),
            ])
            ->action(function (BloodDonor $record, array $data): void {
                $user = self::currentUser();
                assert($user instanceof User);

                app(BloodDonorService::class)->markContacted($record, $user, (string) $data['note']);
                Notification::make()->success()->title('Contact recorded')->send();
            });
    }

    public static function removeAction(): Action
    {
        return Action::make('remove')
            ->label('Remove')
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('danger')
            ->visible(fn (BloodDonor $record): bool => (bool) self::currentUser()?->can('delete', $record))
            ->requiresConfirmation()
            ->modalHeading('Remove from the blood donor register?')
            ->modalDescription('Their blood details are deleted. Use this when the donor asks to leave or can no longer give blood.')
            ->schema([TextInput::make('reason')->required()->maxLength(255)->placeholder('e.g. Asked by phone to be removed')])
            ->action(function (BloodDonor $record, array $data): void {
                try {
                    app(BloodDonorService::class)->withdraw($record, self::currentUser(), (string) $data['reason']);
                } catch (DomainException $e) {
                    Notification::make()->danger()->title('Not removed')->body($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Removed from the register')->send();
            });
    }

    /**
     * Only donors who are not archived or merged.
     *
     * @return Builder<BloodDonor>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<BloodDonor> $query */
        $query = parent::getEloquentQuery()->with('donor')->whereHas('donor');

        return $query;
    }

    public static function currentUser(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListBloodDonors::route('/'),
            'create' => CreateBloodDonor::route('/create'),
            'edit' => EditBloodDonor::route('/{record}/edit'),
        ];
    }
}

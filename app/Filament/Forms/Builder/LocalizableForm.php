<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Components\BelongsToSelect;
use App\Models\Localizable;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

final class LocalizableForm extends FormBuilder
{
    public static function attributeFields(): array
    {
        return [
            TextEntry::make('localizable_type')
                ->label(__('Target type'))
                ->state(static fn (Localizable $record): string => $record->localizable_type),

            TextEntry::make('localizable_id')
                ->label(__('Target ID'))
                ->state(static fn (Localizable $record) => $record->localizable_id),

            BelongsToSelect::make('language_id')
                ->required()
                ->rule(self::uniqueTranslationRule(...))
                ->validationMessages([
                    'unique' => __('A translation already exists for this record, language, and field.'),
                ]),

            TextInput::make('field')
                ->default('name')
                ->rule('string')
                ->dehydrateStateUsing(self::normalizeField(...)),

            Textarea::make('value')
                ->required()
                ->columnSpanFull(),
        ];
    }

    private static function uniqueTranslationRule(Get $get, Localizable $record): Unique
    {
        // This rule is built before field validation, 
        // so it's better to handle non-string input.
        $field = self::normalizeField($get('field'));

        return Rule::unique(Localizable::class, 'language_id')
            ->ignore($record)
            ->where('localizable_type', $record->localizable_type)
            ->where('localizable_id', $record->localizable_id)
            ->where(static function (Builder $query) use ($field): void {
                $query->where('field', $field);

                if ($field === 'name') {
                    $query->orWhereNull('field')->orWhere('field', '');
                }
            });
    }

    private static function normalizeField(mixed $state): string
    {
        $field = is_string($state) ? trim($state) : '';

        return $field === '' ? 'name' : $field;
    }
}

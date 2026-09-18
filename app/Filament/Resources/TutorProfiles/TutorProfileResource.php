<?php

namespace App\Filament\Resources\TutorProfiles;

use App\Filament\Resources\TutorProfiles\Pages\CreateTutorProfile;
use App\Filament\Resources\TutorProfiles\Pages\EditTutorProfile;
use App\Filament\Resources\TutorProfiles\Pages\ListTutorProfiles;
use App\Filament\Resources\TutorProfiles\Schemas\TutorProfileForm;
use App\Filament\Resources\TutorProfiles\Tables\TutorProfilesTable;
use App\Models\TutorProfile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TutorProfileResource extends Resource
{
    protected static ?string $model = TutorProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return TutorProfileForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TutorProfilesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTutorProfiles::route('/'),
            'create' => CreateTutorProfile::route('/create'),
            'edit' => EditTutorProfile::route('/{record}/edit'),
        ];
    }
}

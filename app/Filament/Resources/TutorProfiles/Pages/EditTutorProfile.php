<?php

namespace App\Filament\Resources\TutorProfiles\Pages;

use App\Filament\Resources\TutorProfiles\TutorProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTutorProfile extends EditRecord
{
    protected static string $resource = TutorProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\TutorProfiles\Pages;

use App\Filament\Resources\TutorProfiles\TutorProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTutorProfiles extends ListRecords
{
    protected static string $resource = TutorProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

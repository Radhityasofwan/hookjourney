<?php

namespace App\Filament\Merchant\Resources\CourseReviewResource\Pages;

use App\Filament\Merchant\Resources\CourseReviewResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCourseReviews extends ListRecords
{
    protected static string $resource = CourseReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Biasanya review resource tidak memiliki tombol 'Create'
            // karena review dibuat oleh siswa.
        ];
    }
}
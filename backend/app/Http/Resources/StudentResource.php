<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A Resource decides what the JSON looks like. The database has
 * class_year, but the Angular Student interface says classYear, so the
 * API is the one that adapts: the frontend model stays untouched.
 */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'faculty' => $this->faculty,
            'classYear' => $this->class_year,
            'quote' => $this->quote,
            // No photo yet? Send the placeholder that already lives in Angular's /public folder.
            'photo' => $this->photo ?? 'images/placeholder-portrait.svg',
            'featured' => $this->featured,
        ];
    }
}

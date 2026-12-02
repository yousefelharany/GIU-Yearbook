<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    // The only values the API accepts for faculty. One list, used by the
    // validation rules AND by the factory, so they can never disagree.
    public const FACULTIES = ['Engineering', 'Informatics', 'Design', 'Business'];

    // STEP 1: $fillable = the columns that create() and update() may set.
    // COMMON MISTAKE: forgetting it gives MassAssignmentException.
    protected $fillable = [
        'name', 'faculty', 'class_year', 'quote', 'photo', 'photo_public_id', 'featured',
    ];

    // STEP 2: casts turn database values into the right PHP type, so the
    // JSON says true/false instead of 1/0.
    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'class_year' => 'integer',
        ];
    }

    // STEP 3: A query scope = a reusable piece of query.
    // Student::query()->filter([...]) reads much better than a long chain.
    // when($value, fn) only adds the condition if $value is not empty,
    // so a missing ?search= or ?faculty= simply does nothing.
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($filters['faculty'] ?? null, fn (Builder $q, string $faculty) => $q->where('faculty', $faculty));
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Rules\ValidCpf;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'cpf',
        'name',
        'department_id',
        'job_title_id',
        'registration_number',
        'is_active',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return Attribute<string, mixed> */
    protected function cpf(): Attribute
    {
        return Attribute::make(
            set: static fn (mixed $value): string => ValidCpf::validatedDigits($value)
                ?? throw new InvalidArgumentException('O CPF do funcionário deve ser válido.'),
        );
    }

    /** @return Attribute<string|null, never> */
    protected function formattedCpf(): Attribute
    {
        return Attribute::get(static function (mixed $value, array $attributes): ?string {
            $cpf = $attributes['cpf'] ?? null;

            if ($cpf === null) {
                return null;
            }

            return substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2);
        });
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<JobTitle, $this> */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Evaluation, $this> */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }
}

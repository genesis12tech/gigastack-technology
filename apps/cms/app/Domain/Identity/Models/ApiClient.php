<?php

namespace App\Domain\Identity\Models;

use Database\Factories\ApiClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

/**
 * A machine caller of /api/v1 (the website), not a person. Its Sanctum tokens carry the abilities (FR-A03).
 *
 * @property string $id
 * @property string $name
 */
#[Fillable(['name'])]
#[UseFactory(ApiClientFactory::class)]
class ApiClient extends Model
{
    /** @use HasFactory<ApiClientFactory> */
    use HasApiTokens, HasFactory, HasUlids;
}

<?php

namespace App\Domain\Publishing\Models;

use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A redirect (FR-C11, Redirect in the contract): a published slug change adds a 301 from the old path.
 *
 * @property string $from_path
 * @property string $to_path
 * @property int $type
 */
#[Fillable(['from_path', 'to_path', 'type'])]
#[UseFactory(RedirectFactory::class)]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One API, MCP or packages.json request, recorded by the RecordUsage middleware.
 */
#[Fillable(['channel', 'name', 'client', 'status'])]
class UsageEvent extends Model
{
    public const UPDATED_AT = null;
}

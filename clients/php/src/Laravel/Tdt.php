<?php

declare(strict_types=1);

namespace JGelon\TestDataTool\Laravel;

use Illuminate\Support\Facades\Facade;
use JGelon\TestDataTool\TestDataTool;

/**
 * @method static \JGelon\TestDataTool\SearchBuilder search(int|string $dataType)
 * @method static \JGelon\TestDataTool\ClaimBuilder claim(int|string $dataType)
 * @method static \JGelon\TestDataTool\DataTypesApi dataTypes()
 * @method static \JGelon\TestDataTool\ObjectsApi objects()
 *
 * @see TestDataTool
 */
final class Tdt extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TestDataTool::class;
    }
}

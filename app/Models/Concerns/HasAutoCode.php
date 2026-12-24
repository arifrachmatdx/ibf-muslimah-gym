<?php

namespace App\Models\Concerns;

use App\Support\CodeGenerator;

trait HasAutoCode
{
    public static function bootHasAutoCode(): void
    {
        static::creating(function (self $model): void {
            if (filled($model->code)) {
                return;
            }

            $prefix = null;
            if (method_exists($model, 'resolveAutoCodePrefix')) {
                $prefix = $model->resolveAutoCodePrefix();
            }

            $model->code = CodeGenerator::next(static::class, null, $prefix);
        });
    }

    abstract public static function autoCodePrefix(): string;

    public function initializeHasAutoCode(): void
    {
        $this->mergeFillable(['code']);
    }
}

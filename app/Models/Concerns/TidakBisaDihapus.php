<?php

namespace App\Models\Concerns;

trait TidakBisaDihapus
{
    protected static function bootTidakBisaDihapus(): void
    {
        static::deleting(fn () => abort(403, 'Catatan ini tidak boleh dihapus.'));
    }
}

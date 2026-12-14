<?php

namespace App\Models;

use Illuminate\Support\Facades\Crypt;

trait HasEncryptedId
{
    protected function initializeHasEncryptedId(): void
    {
        $this->append('encrypted_id');
    }

    public function getEncryptedIdAttribute(): ?string
    {
        $key = $this->getKey();

        return $key === null ? null : Crypt::encryptString((string) $key);
    }
}

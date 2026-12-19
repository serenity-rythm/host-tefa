<?php

namespace App\Services\Hosting\FileManager;

use RuntimeException;

/** Galat File Manager yang aman ditampilkan ke pengguna (pesan sudah berbahasa Indonesia). */
class FileManagerException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}

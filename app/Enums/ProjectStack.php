<?php

namespace App\Enums;

enum ProjectStack: string
{
    case StaticHtml = 'static';
    case PhpNative = 'php';
    case Laravel = 'laravel';
    case NodeJs = 'nodejs';
    case Python = 'python';

    public function label(): string
    {
        return (string) config("stacks.stacks.{$this->value}.label", $this->value);
    }

    /** Nama pendek untuk chip di daftar admin. */
    public function shortLabel(): string
    {
        return (string) config("stacks.stacks.{$this->value}.short_label", $this->value);
    }

    /** Nama pendek untuk chip di daftar admin. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::StaticHtml => 'Static',
            self::PhpNative => 'PHP',
            self::Laravel => 'Laravel',
            self::NodeJs => 'Node.js',
            self::Python => 'Python',
        };
    }

    public function usesPhp(): bool
    {
        return in_array($this, [self::PhpNative, self::Laravel], true);
    }

    public function needsPort(): bool
    {
        return in_array($this, [self::NodeJs, self::Python], true);
    }

    public function defaultStartCommand(): ?string
    {
        return match ($this) {
            self::NodeJs => 'npm start',
            self::Python => 'gunicorn app:app',
            default => null,
        };
    }
}

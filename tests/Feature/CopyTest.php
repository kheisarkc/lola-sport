<?php

use Carbon\CarbonImmutable;
use Symfony\Component\Finder\Finder;

// Aturan copy di AGENTS.md: tanpa en dash/em dash di teks yang dilihat pengguna.

it('formats time ranges with a plain spaced hyphen', function () {
    $start = CarbonImmutable::parse('2026-11-10 18:00');

    expect(rentang_jam($start, $start->addHour()))->toBe('18.00 - 19.00');
});

it('keeps en dashes and em dashes out of views and app strings', function () {
    $offenders = [];
    $files = Finder::create()->files()->in([resource_path('views'), app_path()])->name(['*.php']);

    foreach ($files as $file) {
        foreach (preg_split('/\R/', $file->getContents()) ?: [] as $number => $line) {
            if (preg_match('/[–—]/u', $line) === 1) {
                $offenders[] = $file->getRelativePathname().':'.($number + 1);
            }
        }
    }

    expect($offenders)->toBe([]);
});

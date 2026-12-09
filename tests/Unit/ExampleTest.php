<?php

use Illuminate\Support\Str;

it('slugifies a teacher name', function (): void {
    expect(Str::slug('ClassFlow Teacher'))->toBe('classflow-teacher');
});

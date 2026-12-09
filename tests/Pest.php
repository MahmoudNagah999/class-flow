<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a
| specific PHPUnit test case class. By default, that class is
| "PHPUnit\Framework\TestCase". Of course, you may need to change it
| to utilize the Laravel testing functionality in your tests.
|
*/

uses(TestCase::class)->in('Feature');

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Date;
use UAMSWeb\Aether\Fieldtypes\Rules\DateBoundary;
use UAMSWeb\Aether\Fieldtypes\Support\DateBoundaryEngine;
use UAMSWeb\Aether\Fieldtypes\Support\DefaultEgressGuard;
use UAMSWeb\Aether\Fieldtypes\Tests\Support\ArchViolations;

/**
 * Structural rules that keep the add-on's decisions true after the pull request that made them.
 *
 * Each rule is paired with a control that must hold: `arch()` reads direct references only, so a
 * matcher that matches nothing passes on any tree. A control names a class that does use the thing
 * the rule forbids (a real one where `src/` has it, `ArchViolations` where it does not) and expects
 * `toUse`. `arch()` is static: a class name built in a string or reached by dynamic dispatch is not
 * seen, a namespace no installed package or tree maps (the host site's `App`) has no classes to find
 * so a rule against it cannot fail, and a green result says nothing about behavior or mutation coverage.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('the date boundary engine stays free of framework classes')
    ->expect(DateBoundaryEngine::class)
    ->not->toUse(['Illuminate', 'Statamic']);

arch('the framework control: the matcher sees a framework class where one is used')
    ->expect(Date::class)
    ->toUse('Statamic');

arch('the add-on calls no debugging or evaluation function')
    ->expect('UAMSWeb\Aether\Fieldtypes')
    ->not->toUse(['dd', 'dump', 'var_dump', 'print_r', 'ray', 'eval']);

arch('the function control: the matcher sees a debugging function where one is called')
    ->expect(ArchViolations::class)
    ->toUse('var_dump');

arch('the add-on opens no connection except through the framework HTTP client')
    ->expect('UAMSWeb\Aether\Fieldtypes')
    ->not->toUse(['curl_init', 'curl_exec', 'fsockopen', 'stream_socket_client', 'socket_create', 'get_headers', 'GuzzleHttp', 'Symfony\Component\HttpClient']);

arch('the network function control: the matcher sees a network function where one is called')
    ->expect(ArchViolations::class)
    ->toUse('curl_init');

arch('the HTTP client control: the matcher sees the framework HTTP client where it is used')
    ->expect(DefaultEgressGuard::class)
    ->toUse(Http::class);

arch('the support and service classes do not depend on the fieldtypes')
    ->expect(['UAMSWeb\Aether\Fieldtypes\Support', 'UAMSWeb\Aether\Fieldtypes\Services'])
    ->not->toUse('UAMSWeb\Aether\Fieldtypes\Fieldtypes');

arch('the layering control: the matcher sees a reference from one add-on namespace to another')
    ->expect(DateBoundary::class)
    ->toUse('UAMSWeb\Aether\Fieldtypes\Support');

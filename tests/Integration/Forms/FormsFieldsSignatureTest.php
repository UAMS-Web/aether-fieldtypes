<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Statamic\Facades\Antlers;

/**
 * Tests the public-form signature template (UAMS-Web/uams-statamic-archive#674). `signature.antlers.html`
 * renders a canvas capture surface (driven client-side by the Alpine
 * `signatureField` component) plus an accessible typed-name + attestation
 * fallback, writing the submitted value into a hidden input named for the field
 * handle. Client-side canvas capture (touch/mouse drawing) is out of scope for a
 * server render test and is verified in-browser.
 *
 * @command vendor/bin/pest tests/Integration/Views/FormsFieldsSignatureTest.php
 */

/**
 * Render the signature form template against a hand-built context.
 *
 * @param  array<string, mixed>  $overrides
 */
function renderSignatureField(array $overrides = []): string
{
    return (string) Antlers::parse(
        File::get(__DIR__.'/../../../resources/views/forms/fields/signature.antlers.html'),
        [
            'handle' => 'signature',
            'id' => 'form-signature',
            'value' => '',
            'validate' => [],
            'error' => null,
            ...$overrides,
        ],
        true,
    );
}

it('renders the canvas capture surface bound to the Alpine signature component', function (): void {
    $out = renderSignatureField();

    expect($out)->toContain('x-data="signatureField()"');
    expect($out)->toContain('<canvas');
    expect($out)->toContain('x-ref="canvas"');
});

it('submits through a hidden input named for the field handle', function (): void {
    $out = renderSignatureField();

    expect($out)->toContain('type="hidden"');
    expect($out)->toContain('name="signature"');
    expect($out)->toContain(':value="value"');
});

it('renders the accessible typed-name and attestation fallback', function (): void {
    $out = renderSignatureField();

    // Typed-name input + attestation checkbox, both label-associated
    expect($out)->toContain('id="form-signature-typed"');
    expect($out)->toContain('x-model="typedName"');
    expect($out)->toContain('id="form-signature-attest"');
    expect($out)->toContain('type="checkbox"');
    expect($out)->toContain('x-model="attested"');
    // Mode toggles between draw and type
    expect($out)->toContain('useTypeMode()');
    expect($out)->toContain('useDrawMode()');
});

it('keeps the typed fallback hidden until Alpine toggles it', function (): void {
    // The type-mode block ships display:none so it does not flash before Alpine inits.
    $out = renderSignatureField();

    expect($out)->toContain('x-show="mode === \'type\'"');
    expect($out)->toContain('style="display: none;"');
});

it('links the error to the drawing area and the typed name, never to the hidden input', function (): void {
    $out = renderSignatureField(['error' => 'The signature field is required.', 'instructions' => 'Sign above']);

    expect($out)->toContain('is-invalid')
        ->toMatch('/<canvas[^>]*aria-describedby="form-signature-error"/')
        ->toMatch('/<input[^>]*id="form-signature-typed"[^>]*aria-invalid="true" aria-describedby="form-signature-error"/')
        ->not->toMatch('/<input\s+type="hidden"[^>]*aria-/')
        ->and(substr_count($out, 'aria-describedby='))->toBe(2);
});

it('links the instructions to both signature controls when there is no error', function (): void {
    $out = renderSignatureField(['instructions' => 'Sign above']);

    expect(substr_count($out, 'aria-describedby="form-signature-instructions"'))->toBe(2)
        ->and($out)->not->toContain('form-signature-error')
        ->not->toContain('aria-invalid');
});

it('preserves a prior submission value for re-render after a validation error', function (): void {
    // The server-rendered value seeds the hidden input; Alpine reads it on init.
    $out = renderSignatureField(['value' => 'Jane Q. Public']);

    expect($out)->toContain('value="Jane Q. Public"');
});

it('shows a drawn signature as its image and offers no way to change it when the field is read only', function (): void {
    $png = 'data:image/png;base64,iVBORw0KGgo=';

    $out = renderSignatureField(['visibility' => 'read_only', 'value' => $png]);

    expect($out)->toContain('<img')
        ->and($out)->toContain('src="'.$png.'"')
        ->and($out)->not->toContain('<canvas')
        ->and($out)->not->toContain('<button')
        ->and($out)->not->toContain('x-data')
        ->and($out)->not->toContain('x-model')
        ->and($out)->not->toContain('typed')
        ->and($out)->toContain('name="signature"')
        ->and($out)->toContain('value="'.$png.'"');
});

it('shows a typed signature as text and posts it unchanged when the field is read only', function (): void {
    $out = renderSignatureField(['visibility' => 'read_only', 'value' => 'Ada Lovelace']);

    expect($out)->toContain('Ada Lovelace')
        ->and($out)->not->toContain('<img')
        ->and($out)->not->toContain('<canvas')
        ->and($out)->not->toContain('<button')
        ->and($out)->toContain('value="Ada Lovelace"');
});

it('shows nothing to sign and posts an empty value for an empty read-only signature', function (): void {
    $out = renderSignatureField(['visibility' => 'read_only', 'value' => '']);

    expect($out)->not->toContain('<canvas')
        ->and($out)->not->toContain('<img')
        ->and($out)->toContain('value=""');
});

it('renders the capture surface as before when visibility is visible or unset', function (?string $visibility): void {
    $out = renderSignatureField($visibility === null ? [] : ['visibility' => $visibility]);

    expect($out)->toContain('x-data="signatureField()"')
        ->and($out)->toContain('<canvas')
        ->and($out)->toContain('useTypeMode()');
})->with(['unset' => [null], 'visible' => ['visible']]);

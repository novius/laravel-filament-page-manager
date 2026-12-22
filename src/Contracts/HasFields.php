<?php

namespace Novius\LaravelFilamentPageManager\Contracts;

use Filament\Schemas\Components\Component;

/**
 * A special page with its own fields, whatever the template of the page: they are shown in a tab of the page form
 * when the special page is chosen, and saved in the extras of the page, along with those of the template.
 * Name them `extras.special.*`, so that they never share a key with a field of the template.
 */
interface HasFields
{
    /**
     * @return array<Component>
     */
    public function fields(): array;

    /**
     * The casts of the fields, keyed by their path in the extras (`special.*`).
     *
     * @return array<string, mixed>
     */
    public function casts(): array;
}

<?php

namespace App\GraphQL\Directives;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Nuwave\Lighthouse\Schema\Directives\BaseDirective;
use Nuwave\Lighthouse\Schema\Values\FieldValue;
use Nuwave\Lighthouse\Support\Contracts\FieldMiddleware;

/**
 * Only site admins may use the field. Anyone can join the site and get a token, and this API reads and writes
 * raw Items (drafts, private contact details) and the ledger (visitors' enquiries), so being signed in is not enough.
 * Goes after @guard.
 */
final class AdminDirective extends BaseDirective implements FieldMiddleware
{
    public static function definition(): string
    {
        return /** @lang GraphQL */ 'directive @admin on FIELD_DEFINITION';
    }

    public function handleField(FieldValue $fieldValue): void
    {
        $fieldValue->wrapResolver(fn (callable $resolver) => function (...$args) use ($resolver) {
            if (Auth::user()?->is_admin !== true) {
                throw new AuthorizationException('Only site admins can do this.');
            }

            return $resolver(...$args);
        });
    }
}

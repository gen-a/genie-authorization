<?php

declare(strict_types=1);

namespace Genie\Authorization\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Fired after a role or permission relationship has changed.
 *
 * The subject is the model whose relationship was modified: the host User,
 * a Role, or a Permission. The changes array follows Eloquent's sync format.
 */
class AuthorizationRelationChanged
{
    /**
     * @param Model $subject Model whose authorization relationship changed.
     * @param string $relationship Relationship name: roles or permissions.
     * @param array<string, array<int, int|string>> $changes Attached, detached, and updated pivot IDs.
     */
    public function __construct(
        public readonly Model $subject,
        public readonly string $relationship,
        public readonly array $changes,
    ) {
    }
}

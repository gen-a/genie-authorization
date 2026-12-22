<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class AuthorizationMigrationKeyTypeTest extends TestCase
{
    #[Test]
    public function user_pivot_migrations_support_uuid_and_ulid_primary_keys(): void
    {
        $original = [
            'authorization.user.table' => config('authorization.user.table'),
            'authorization.user.primary_key' => config('authorization.user.primary_key'),
            'authorization.user.key_type' => config('authorization.user.key_type'),
            'authorization.tables.user_roles' => config('authorization.tables.user_roles'),
            'authorization.tables.user_permissions' => config('authorization.tables.user_permissions'),
        ];

        $migrationFiles = [
            __DIR__ . '/../database/migrations/2026_12_21_000003_create_authorization_user_roles_table.php',
            __DIR__ . '/../database/migrations/2026_12_21_000004_create_authorization_user_permissions_table.php',
        ];

        try {
            foreach (['uuid' => 36, 'ulid' => 26] as $keyType => $length) {
                $userTable = "authorization_test_users_{$keyType}";
                $rolesTable = "authorization_test_user_roles_{$keyType}";
                $permissionsTable = "authorization_test_user_permissions_{$keyType}";

                Schema::create($userTable, function ($table) use ($keyType): void {
                    $keyType === 'uuid' ? $table->uuid('id')->primary() : $table->ulid('id')->primary();
                });

                config([
                    'authorization.user.table' => $userTable,
                    'authorization.user.primary_key' => 'id',
                    'authorization.user.key_type' => $keyType,
                    'authorization.tables.user_roles' => $rolesTable,
                    'authorization.tables.user_permissions' => $permissionsTable,
                ]);

                foreach ($migrationFiles as $migrationFile) {
                    $migration = require $migrationFile;
                    $migration->up();
                }

                foreach ([$rolesTable, $permissionsTable] as $pivotTable) {
                    $column = DB::selectOne("SHOW COLUMNS FROM `{$pivotTable}` WHERE Field = 'user_id'");

                    self::assertNotNull($column);
                    self::assertStringContainsString("({$length})", strtolower((string) $column->Type));
                }

                Schema::withoutForeignKeyConstraints(function () use ($rolesTable, $permissionsTable, $userTable): void {
                    Schema::dropIfExists($rolesTable);
                    Schema::dropIfExists($permissionsTable);
                    Schema::dropIfExists($userTable);
                });
            }
        } finally {
            config($original);
        }
    }
}

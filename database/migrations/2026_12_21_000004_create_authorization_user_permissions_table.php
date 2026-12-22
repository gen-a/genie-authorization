<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $userTable = config('authorization.user.table', 'users');
        $userPrimaryKey = config('authorization.user.primary_key', 'id');
        $userKeyType = config('authorization.user.key_type', 'bigint');

        Schema::create(config('authorization.tables.user_permissions', 'authorization_user_permissions'), function (Blueprint $table) use ($userTable, $userPrimaryKey, $userKeyType): void {
            $this->addUserKey($table, $userKeyType);
            $table->foreign('user_id')->references($userPrimaryKey)->on($userTable)->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained(config('authorization.tables.permissions', 'authorization_permissions'))->cascadeOnDelete();
            $table->primary(['user_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('authorization.tables.user_permissions', 'authorization_user_permissions'));
    }

    private function addUserKey(Blueprint $table, string $type): void
    {
        match ($type) {
            'uuid' => $table->uuid('user_id'),
            'ulid' => $table->ulid('user_id'),
            'bigint' => $table->unsignedBigInteger('user_id'),
            default => throw new InvalidArgumentException("Unsupported authorization user key type [{$type}]."),
        };
    }
};

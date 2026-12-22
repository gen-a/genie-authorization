<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('authorization.tables.role_permissions', 'authorization_role_permissions'), function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained(config('authorization.tables.roles', 'authorization_roles'))->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained(config('authorization.tables.permissions', 'authorization_permissions'))->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('authorization.tables.role_permissions', 'authorization_role_permissions'));
    }
};

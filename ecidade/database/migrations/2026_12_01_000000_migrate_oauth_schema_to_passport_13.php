<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('This migration requires PostgreSQL.');
        }

        DB::transaction(function (): void {
            $this->assertLegacySchema();
            $clients = DB::table('oauth_clients')->orderBy('id')->get();
            $ownerType = $this->ownerMorphType($clients);

            $this->assertNoClientForeignKeys();
            $this->assertNoOrphanedClientReferences();

            Schema::create('oauth_client_id_migration_map', function (Blueprint $table): void {
                $table->bigInteger('legacy_id')->primary();
                $table->uuid('passport13_id')->unique();
            });

            Schema::table('oauth_clients', function (Blueprint $table): void {
                $table->uuid('passport13_id')->nullable();
                $table->nullableMorphs('owner');
                $table->text('redirect_uris')->nullable();
                $table->text('grant_types')->nullable();
            });

            if (!Schema::hasColumn('oauth_clients', 'provider')) {
                Schema::table('oauth_clients', function (Blueprint $table): void {
                    $table->string('provider')->nullable();
                });
            }

            foreach ($clients as $client) {
                $legacyId = (int) $client->id;
                $passport13Id = $this->clientUuid($legacyId);
                $redirectUris = $this->redirectUris($client->redirect);
                $grantTypes = $this->grantTypes($client, $redirectUris);
                $isOwned = !empty($client->user_id);

                DB::table('oauth_client_id_migration_map')->insert([
                    'legacy_id' => $legacyId,
                    'passport13_id' => $passport13Id,
                ]);

                DB::table('oauth_clients')->where('id', $legacyId)->update([
                    'passport13_id' => $passport13Id,
                    'owner_type' => $isOwned ? $ownerType : null,
                    'owner_id' => $isOwned ? $client->user_id : null,
                    'redirect_uris' => $this->encodeJson($redirectUris),
                    'grant_types' => $this->encodeJson($grantTypes),
                ]);
            }

            DB::statement('ALTER TABLE oauth_clients ALTER COLUMN redirect_uris SET NOT NULL');
            DB::statement('ALTER TABLE oauth_clients ALTER COLUMN grant_types SET NOT NULL');

            foreach (['oauth_access_tokens', 'oauth_auth_codes'] as $tableName) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->uuid('passport13_client_id')->nullable();
                });

                DB::statement(
                    "UPDATE {$tableName} AS oauth_record
                     SET passport13_client_id = client_map.passport13_id
                     FROM oauth_client_id_migration_map AS client_map
                     WHERE oauth_record.client_id = client_map.legacy_id"
                );

                if (DB::table($tableName)->whereNull('passport13_client_id')->exists()) {
                    throw new RuntimeException("A client reference in {$tableName} could not be remapped.");
                }

                DB::table($tableName)->update(['revoked' => true]);
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('client_id');
                });
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->renameColumn('passport13_client_id', 'client_id');
                });
                DB::statement("ALTER TABLE {$tableName} ALTER COLUMN client_id SET NOT NULL");
            }

            DB::table('oauth_refresh_tokens')->update(['revoked' => true]);

            Schema::table('oauth_clients', function (Blueprint $table): void {
                $table->dropPrimary();
            });
            Schema::table('oauth_clients', function (Blueprint $table): void {
                $table->dropColumn('id');
            });
            Schema::table('oauth_clients', function (Blueprint $table): void {
                $table->renameColumn('passport13_id', 'id');
            });
            Schema::table('oauth_clients', function (Blueprint $table): void {
                $table->primary('id');
                $table->dropColumn([
                    'redirect',
                    'personal_access_client',
                    'password_client',
                    'user_id',
                ]);
            });

            Schema::dropIfExists('oauth_personal_access_clients');
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This OAuth schema migration is irreversible. Restore the pre-migration database backup instead.'
        );
    }

    private function assertLegacySchema(): void
    {
        foreach ([
            'oauth_clients' => ['id', 'redirect', 'personal_access_client', 'password_client', 'user_id'],
            'oauth_access_tokens' => ['id', 'client_id', 'revoked'],
            'oauth_auth_codes' => ['id', 'client_id', 'revoked'],
            'oauth_refresh_tokens' => ['id', 'revoked'],
        ] as $tableName => $columns) {
            if (!Schema::hasTable($tableName)) {
                throw new RuntimeException("Required legacy OAuth table {$tableName} does not exist.");
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($tableName, $column)) {
                    throw new RuntimeException("Required legacy OAuth column {$tableName}.{$column} does not exist.");
                }
            }
        }

        foreach (['owner_type', 'owner_id', 'grant_types', 'redirect_uris', 'passport13_id'] as $column) {
            if (Schema::hasColumn('oauth_clients', $column)) {
                throw new RuntimeException('The oauth_clients table is not in the expected Passport 10 format.');
            }
        }

        foreach ([
            'oauth_clients' => 'id',
            'oauth_access_tokens' => 'client_id',
            'oauth_auth_codes' => 'client_id',
        ] as $tableName => $column) {
            $type = DB::selectOne(
                'SELECT data_type FROM information_schema.columns
                 WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?',
                [$tableName, $column]
            );

            if ($type === null || $type->data_type !== 'bigint') {
                throw new RuntimeException("The legacy {$tableName}.{$column} column must be a PostgreSQL bigint.");
            }
        }

        if (Schema::hasTable('oauth_client_id_migration_map')) {
            throw new RuntimeException('The OAuth client ID migration map already exists.');
        }
    }

    private function ownerMorphType($clients): ?string
    {
        foreach ($clients as $client) {
            if (!empty($client->user_id)) {
                $provider = (isset($client->provider) ? $client->provider : null)
                    ?: config('auth.guards.api.provider');
                $model = config("auth.providers.{$provider}.model");

                if (!is_string($model) || !class_exists($model)) {
                    throw new RuntimeException('The API user model could not be resolved for OAuth client ownership.');
                }

                return (new $model())->getMorphClass();
            }
        }

        return null;
    }

    private function assertNoClientForeignKeys(): void
    {
        $foreignKeys = DB::select(
            "SELECT conname, conrelid::regclass::text AS table_name
             FROM pg_constraint
             WHERE contype = 'f'
               AND confrelid = 'oauth_clients'::regclass"
        );

        if ($foreignKeys !== []) {
            $names = array_map(
                static function ($foreignKey): string {
                    return "{$foreignKey->table_name}.{$foreignKey->conname}";
                },
                $foreignKeys
            );

            throw new RuntimeException(
                'OAuth clients have foreign keys outside the supported Passport tables: ' . implode(', ', $names)
            );
        }
    }

    private function assertNoOrphanedClientReferences(): void
    {
        foreach (['oauth_access_tokens', 'oauth_auth_codes'] as $tableName) {
            $hasOrphan = DB::table("{$tableName} AS oauth_record")
                ->leftJoin('oauth_clients AS oauth_client', 'oauth_client.id', '=', 'oauth_record.client_id')
                ->whereNotNull('oauth_record.client_id')
                ->whereNull('oauth_client.id')
                ->exists();

            if ($hasOrphan) {
                throw new RuntimeException("The legacy {$tableName} table contains an unknown OAuth client ID.");
            }
        }
    }

    private function clientUuid(int $legacyId): string
    {
        $namespace = hex2bin('6ba7b8109dad11d180b400c04fd430c8');
        $hash = sha1($namespace . 'ecidade:passport10-client:' . $legacyId, true);
        $hash[6] = chr((ord($hash[6]) & 0x0f) | 0x50);
        $hash[8] = chr((ord($hash[8]) & 0x3f) | 0x80);
        $hex = bin2hex(substr($hash, 0, 16));

        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
            . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
    }

    private function redirectUris(?string $redirect): array
    {
        if ($redirect === null || trim($redirect) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $redirect)), static function (string $uri): bool {
            return $uri !== '';
        }));
    }

    private function encodeJson(array $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES);

        if (!is_string($json)) {
            throw new RuntimeException('An OAuth client value could not be encoded as JSON: ' . json_last_error_msg());
        }

        return $json;
    }

    private function grantTypes($client, array $redirectUris): array
    {
        $grantTypes = [];
        $confidential = $client->secret !== null && $client->secret !== '';
        if ($redirectUris !== []) {
            $grantTypes[] = 'authorization_code';
            $grantTypes[] = 'implicit';
        }

        if ((bool) $client->password_client) {
            $grantTypes[] = 'password';
        }

        if ((bool) $client->personal_access_client && $confidential) {
            $grantTypes[] = 'personal_access';
        }

        if ($confidential) {
            $grantTypes[] = 'client_credentials';
        }

        $grantTypes[] = 'refresh_token';

        return $grantTypes;
    }
};

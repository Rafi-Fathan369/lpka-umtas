<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Also repairs databases that already ran the original Phase 9 migration.
        if (! Schema::hasColumn('external_identities', 'identity_key')) {
            Schema::table('external_identities', function (Blueprint $table): void {
                $table->char('identity_key', 64)->nullable();
            });
        }

        DB::transaction(function (): void {
            DB::table('external_identities')->orderBy('id')->chunkById(200, function ($identities): void {
                foreach ($identities as $identity) {
                    $provider = $identity->provider;
                    $subject = $identity->external_subject;
                    if (! preg_match('/^[a-z][a-z0-9_-]{1,39}$/D', $provider) || $subject === ''
                        || ! mb_check_encoding($subject, 'UTF-8') || mb_strlen($subject, 'UTF-8') > 255
                        || preg_match('/[\x00-\x1F\x7F]/', $subject)) {
                        throw new RuntimeException('Pemetaan identitas lama tidak valid; migrasi dihentikan tanpa menghapus data.');
                    }

                    // Freeze the same length-prefixed SHA-256 algorithm used by ExternalIdentity::keyFor.
                    $key = hash('sha256', pack('N', strlen($provider)).$provider.pack('N', strlen($subject)).$subject);
                    if ($identity->identity_key !== null && ! hash_equals($key, $identity->identity_key)) {
                        throw new RuntimeException('Kunci identitas tidak konsisten; migrasi dihentikan tanpa menghapus data.');
                    }
                    if ($identity->identity_key === null) {
                        DB::table('external_identities')->where('id', $identity->id)->update(['identity_key' => $key]);
                    }
                }
            });
        });

        // Install the new guard before removing the collation-dependent constraint.
        if (! Schema::hasIndex('external_identities', ['identity_key'], 'unique')) {
            Schema::table('external_identities', function (Blueprint $table): void {
                $table->unique('identity_key');
            });
        }
        Schema::table('external_identities', function (Blueprint $table): void {
            $table->char('identity_key', 64)->nullable(false)->change();
        });
        if (Schema::hasIndex('external_identities', ['provider', 'external_subject'], 'unique')) {
            Schema::table('external_identities', function (Blueprint $table): void {
                $table->dropUnique(['provider', 'external_subject']);
            });
        }
        Schema::table('external_identities', function (Blueprint $table): void {
            $table->string('external_subject')->change();
        });
    }

    public function down(): void
    {
        // Reinstating the former constraint could merge/reject identities differing in case or spaces.
        throw new RuntimeException('Migrasi keamanan identitas hanya maju; pemetaan yang ada harus dipertahankan.');
    }
};

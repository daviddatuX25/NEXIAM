<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->string('indigenous_peoples_status', 32)->nullable()->after('zip_code');
            $table->string('pwd_status', 32)->nullable()->after('indigenous_peoples_status');
            $table->string('solo_parent_status', 32)->nullable()->after('pwd_status');
            $table->string('four_ps_status', 32)->nullable()->after('solo_parent_status');
        });
    }

    public function down(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->dropColumn([
                'indigenous_peoples_status',
                'pwd_status',
                'solo_parent_status',
                'four_ps_status',
            ]);
        });
    }
};

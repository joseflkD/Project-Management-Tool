<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** In the order they're handed out. Written out so later changes to the model don't alter this. */
    private const COLORS = ['amber', 'blue', 'coral', 'green', 'violet', 'teal', 'pink', 'sand'];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('color', 16)->default('blue');
        });

        // Existing projects take turns, so neighbors differ
        foreach (DB::table('projects')->orderBy('id')->pluck('id') as $i => $id) {
            DB::table('projects')->where('id', $id)->update(['color' => self::COLORS[$i % count(self::COLORS)]]);
        }
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('color');
        });
    }
};

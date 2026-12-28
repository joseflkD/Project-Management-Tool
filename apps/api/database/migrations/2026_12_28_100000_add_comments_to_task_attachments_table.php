<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_attachments', function (Blueprint $table) {
            // Files on a comment rather than on the task itself
            $table->foreignId('comment_id')->nullable()->index()->constrained('task_comments')->cascadeOnDelete();
            // Uploaded for a comment that hasn't been posted yet
            $table->boolean('pending')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('task_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('comment_id');
            $table->dropColumn('pending');
        });
    }
};

<?php

use App\Support\HtmlSanitizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** One-time clean-up of HTML stored before the SafeHtml rule existed (removes scripts, event attributes…). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['products' => ['description', 'composition', 'dosage'], 'categories' => ['description'], 'blog_posts' => ['body'], 'pages' => ['body']] as $table => $columns) {
            DB::table($table)->select(array_merge(['id'], $columns))->orderBy('id')->chunkById(100, function ($rows) use ($table, $columns) {
                foreach ($rows as $row) {
                    $changes = [];
                    foreach ($columns as $column) {
                        $clean = HtmlSanitizer::clean($row->{$column});
                        if ($clean !== $row->{$column}) {
                            $changes[$column] = $clean;
                        }
                    }
                    if ($changes) {
                        DB::table($table)->where('id', $row->id)->update($changes);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        //
    }
};

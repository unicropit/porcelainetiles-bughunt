<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Used to import the previous (agri-input) website's content. That import was
 * removed when the site became a porcelain tile catalogue; the migration is
 * kept, empty, so databases that already ran it stay in step.
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Someone can have many shopping lists and share each on its own, so a board is now found by the list it belongs to.
     * Boards shared before this, and timetables, have an empty ref. The new index is added before the old one goes
     * because MySQL needs one of them for the foreign key at all times.
     */
    public function up(): void
    {
        Schema::table('naija_kitchen_boards', function (Blueprint $table) {
            $table->string('ref', 40)->default('')->after('kind');
            $table->unique(['naija_kitchen_user_id', 'kind', 'ref'], 'nk_boards_user_kind_ref_unique');
        });

        Schema::table('naija_kitchen_boards', function (Blueprint $table) {
            $table->dropUnique(['naija_kitchen_user_id', 'kind']);
        });
    }

    /**
     * Only possible while nobody shares more than one list: boards are people's own data, so none are removed here.
     */
    public function down(): void
    {
        Schema::table('naija_kitchen_boards', function (Blueprint $table) {
            $table->unique(['naija_kitchen_user_id', 'kind']);
        });

        Schema::table('naija_kitchen_boards', function (Blueprint $table) {
            $table->dropUnique('nk_boards_user_kind_ref_unique');
            $table->dropColumn('ref');
        });
    }
};

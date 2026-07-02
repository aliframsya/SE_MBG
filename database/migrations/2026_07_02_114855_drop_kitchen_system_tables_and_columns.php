<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('kitchen_suppliers');
        Schema::dropIfExists('kitchen_user');

        $tablesWithKitchenId = [
            'schools', 'sells', 'submissions', 'recipe_bahan_baku', 'bahan_baku', 'menus'
        ];
        foreach ($tablesWithKitchenId as $tableName) {
            if (Schema::hasColumn($tableName, 'kitchen_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['kitchen_id']);
                    $table->dropColumn('kitchen_id');
                });
            }
        }

        $tablesWithKitchenKode = [
            'karyawans', 'submission_operationals', 'operationals'
        ];
        foreach ($tablesWithKitchenKode as $tableName) {
            if (Schema::hasColumn($tableName, 'kitchen_kode')) {
                Schema::table($tableName, function (Blueprint $table) {
                    // Coba drop foreign key jika ada. Abaikan jika tidak ada.
                    try {
                        $table->dropForeign(['kitchen_kode']);
                    } catch (\Exception $e) { }
                    $table->dropColumn('kitchen_kode');
                });
            }
        }

        Schema::dropIfExists('kitchens');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Fitur ini dihapus secara permanen, rollback tidak diimplementasikan secara otomatis 
        // untuk mengembalikan seluruh struktur yang kompleks.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Regla de negocio: el SKU de proveedor puede repetirse entre variantes
 * (igual que el SKU Daryza). Se quita la restricción única y se deja un
 * índice normal para que las búsquedas sigan siendo rápidas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropUnique(['sku_supplier']);
            $table->index('sku_supplier');
        });
    }

    public function down(): void
    {
        // Solo funciona si no hay SKU de proveedor repetidos en la tabla.
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex(['sku_supplier']);
            $table->unique('sku_supplier');
        });
    }
};

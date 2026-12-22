-- Limpieza completa del módulo de productos (Daryza Core)
-- Usa DELETE (NO TRUNCATE ... CASCADE): así se respetan los ON DELETE de las FKs
-- y order_items conserva el historial (product_id/variant_id/pack_id quedan en NULL).
\set ON_ERROR_STOP on
BEGIN;

-- 1) Referencias polimórficas (no tienen FK, quedarían huérfanas)
DELETE FROM cart_items     WHERE item_type      LIKE 'App\Models\Products\%' ESCAPE '';
DELETE FROM wishlists      WHERE item_type      LIKE 'App\Models\Products\%' ESCAPE '';
DELETE FROM product_media  WHERE mediable_type  LIKE 'App\Models\Products\%' ESCAPE '';
DELETE FROM metadata       WHERE metadatable_type LIKE 'App\Models\Products\%' ESCAPE '';

-- 2) Packs y dinámicas de negocio
DELETE FROM product_pack_items;
DELETE FROM product_packs;
DELETE FROM dynamic_category_items;
DELETE FROM dynamic_categories;

-- 3) Productos y variantes (y sus tablas pivote)
DELETE FROM product_recommendations;
DELETE FROM product_business_line;
DELETE FROM product_category;
DELETE FROM product_specification_values;
DELETE FROM product_variant_attribute_values;
DELETE FROM product_variants;
DELETE FROM products;

-- 4) Catálogos
DELETE FROM product_categories;
DELETE FROM attributes_values;
DELETE FROM attributes;
DELETE FROM business_lines;
DELETE FROM brands;

-- 5) Historial de importaciones
DELETE FROM product_import_sessions;

-- Verificación: todo debe salir en 0
SELECT 'products' t, count(*) FROM products
UNION ALL SELECT 'product_variants', count(*) FROM product_variants
UNION ALL SELECT 'product_categories', count(*) FROM product_categories
UNION ALL SELECT 'attributes', count(*) FROM attributes
UNION ALL SELECT 'business_lines', count(*) FROM business_lines
UNION ALL SELECT 'brands', count(*) FROM brands
UNION ALL SELECT 'dynamic_categories', count(*) FROM dynamic_categories
UNION ALL SELECT 'product_packs', count(*) FROM product_packs
UNION ALL SELECT 'order_items (deben seguir igual)', count(*) FROM order_items;

COMMIT;

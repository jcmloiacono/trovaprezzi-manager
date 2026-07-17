<?php
/**
 * Plugin Name: Trovaprezzi Manager
 * Plugin URI:  https://mloiacono.it
 * Description: Gestisci quali prodotti WooCommerce vengono inclusi nel feed Trovaprezzi senza toccare gli altri attributi.
 * Version:     1.0.3
 * Author:      Mloiacono.it
 * Text Domain: trovaprezzi-manager
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'TM_VERSION', '1.1.0' );
define( 'TM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ──────────────────────────────────────────────
// Auto-migration: fix old uppercase values on update
// ──────────────────────────────────────────────
add_action( 'admin_init', function () {
    if ( ! function_exists( 'wc_get_products' ) ) {
        return;
    }
    $db_version = get_option( 'tm_db_version', '0' );
    if ( version_compare( $db_version, '1.1.0', '<' ) ) {
        tm_migrate_values();
        update_option( 'tm_db_version', '1.1.0' );
    }
} );

function tm_migrate_values() {
    global $wpdb;

    // Fix uppercase VALUE: s:10:"Pubblicato" → s:10:"pubblicato" (same length)
    $fixed_val = (int) $wpdb->query(
        "UPDATE {$wpdb->postmeta}
         SET meta_value = REPLACE(meta_value, 's:10:\"Pubblicato\"', 's:10:\"pubblicato\"')
         WHERE meta_key = '_product_attributes' AND meta_value LIKE '%Pubblicato%'"
    );

    // Fix uppercase NAME: s:11:"Trovaprezzi" → s:11:"trovaprezzi" (same length)
    $fixed_name = (int) $wpdb->query(
        "UPDATE {$wpdb->postmeta}
         SET meta_value = REPLACE(meta_value, 's:11:\"Trovaprezzi\"', 's:11:\"trovaprezzi\"')
         WHERE meta_key = '_product_attributes' AND meta_value LIKE '%Trovaprezzi%'"
    );

    // Fix pa_trovaprezzi taxonomy products via WooCommerce API
    // (can't do via SQL because length differs: 14 vs 11)
    $fixed_tax = 0;
    $api_ids = $wpdb->get_col(
        "SELECT DISTINCT post_id FROM {$wpdb->postmeta}
         WHERE meta_key = '_product_attributes' AND meta_value LIKE '%pa_trovaprezzi%'"
    );
    foreach ( $api_ids as $id ) {
        $id = (int) $id;
        if ( tm_has_legacy_global_attribute( $id ) ) {
            tm_add_attribute( $id );
            $fixed_tax++;
        }
    }

    wc_delete_product_transients();

    $total = $fixed_val + $fixed_name + $fixed_tax;
    if ( $total > 0 ) {
        error_log( sprintf( 'Trovaprezzi Manager: %d prodotti aggiornati (valore: %d, nome: %d, tassonomia: %d).', $total, $fixed_val, $fixed_name, $fixed_tax ) );
    }
}

// ──────────────────────────────────────────────
// Admin Menu
// ──────────────────────────────────────────────
add_action( 'admin_menu', function () {
    add_menu_page(
        'Trovaprezzi Manager',
        'Trovaprezzi',
        'manage_woocommerce',
        'trovaprezzi-manager',
        'tm_render_page',
        'dashicons-tag',
        56
    );
} );

// ──────────────────────────────────────────────
// Enqueue assets
// ──────────────────────────────────────────────
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( $hook !== 'toplevel_page_trovaprezzi-manager' ) {
        return;
    }
    wp_enqueue_style(
        'tm-styles',
        TM_PLUGIN_URL . 'assets/tm-styles.css',
        [],
        TM_VERSION
    );
    wp_enqueue_script(
        'tm-script',
        TM_PLUGIN_URL . 'assets/tm-script.js',
        [ 'jquery' ],
        TM_VERSION,
        true
    );
    wp_localize_script( 'tm-script', 'TM', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'tm_nonce' ),
    ] );
} );

// ──────────────────────────────────────────────
// Helper: get/set Trovaprezzi attribute
// ──────────────────────────────────────────────
//
// IMPORTANTE: Trovaprezzi richiede che l'attributo sia un attributo LOCALE
// (personalizzato per prodotto) con nome esatto "trovaprezzi" e valore
// "pubblicato" (tutto minuscolo) — NON un attributo globale (tassonomia
// "pa_trovaprezzi"). Se WooCommerce ha già creato la tassonomia globale
// "pa_trovaprezzi" in passato, va evitata e/o ripulita: queste funzioni
// gestiscono entrambi i casi.

const TM_ATTR_NAME = 'trovaprezzi';
const TM_ATTR_VALUE = 'pubblicato';

/**
 * Check if a product has the Trovaprezzi attribute set to "pubblicato".
 * Detects BOTH the correct local attribute and a legacy global
 * "pa_trovaprezzi" attribute (so existing bad data is still recognized).
 */
function tm_is_published( int $product_id ): bool {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return false;
    }
    $attributes = $product->get_attributes();

    foreach ( $attributes as $key => $attr ) {
        if ( ! ( $attr instanceof WC_Product_Attribute ) ) {
            continue;
        }

        // Case 1: correct local attribute (name = "trovaprezzi")
        if ( ! $attr->is_taxonomy() && strtolower( trim( $attr->get_name() ) ) === TM_ATTR_NAME ) {
            foreach ( $attr->get_options() as $opt ) {
                if ( strtolower( trim( $opt ) ) === strtolower( TM_ATTR_VALUE ) ) {
                    return true;
                }
            }
        }

        // Case 2: legacy global taxonomy attribute "pa_trovaprezzi"
        if ( $attr->is_taxonomy() && $key === 'pa_trovaprezzi' ) {
            $term_ids = $attr->get_options(); // term IDs for taxonomy attrs
            foreach ( $term_ids as $term_id ) {
                $term = get_term( $term_id, 'pa_trovaprezzi' );
                if ( $term && ! is_wp_error( $term ) && strtolower( trim( $term->name ) ) === strtolower( TM_ATTR_VALUE ) ) {
                    return true;
                }
            }
        }
    }
    return false;
}

/**
 * Returns true if the product currently has the WRONG (global taxonomy)
 * version of the attribute, so we know to clean it up.
 */
function tm_has_legacy_global_attribute( int $product_id ): bool {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return false;
    }
    $attributes = $product->get_attributes();
    foreach ( $attributes as $key => $attr ) {
        if ( $attr instanceof WC_Product_Attribute && $attr->is_taxonomy() && $key === 'pa_trovaprezzi' ) {
            return true;
        }
    }
    return false;
}

/**
 * Add the Trovaprezzi / Pubblicato attribute WITHOUT touching existing
 * attributes. Always creates it as a LOCAL attribute (never a taxonomy),
 * and removes any legacy global "pa_trovaprezzi" attribute if present.
 */
function tm_add_attribute( int $product_id ): bool {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return false;
    }

    $attributes = $product->get_attributes();

    // Strip out any legacy global taxonomy version first
    if ( isset( $attributes['pa_trovaprezzi'] ) ) {
        unset( $attributes['pa_trovaprezzi'] );
    }

    // Local attribute key WooCommerce uses internally is the sanitized name
    $key = sanitize_title( TM_ATTR_NAME );

    // If a correct local one already exists with the right value, nothing to do
    if ( isset( $attributes[ $key ] ) && $attributes[ $key ] instanceof WC_Product_Attribute && ! $attributes[ $key ]->is_taxonomy() ) {
        $existing_options = $attributes[ $key ]->get_options();
        $has_value = false;
        $needs_case_fix = false;
        foreach ( $existing_options as $i => $opt ) {
            if ( strtolower( trim( $opt ) ) === strtolower( TM_ATTR_VALUE ) ) {
                $has_value = true;
                if ( trim( $opt ) !== TM_ATTR_VALUE ) {
                    $existing_options[ $i ] = TM_ATTR_VALUE;
                    $needs_case_fix = true;
                }
                break;
            }
        }
        if ( $has_value ) {
            if ( $needs_case_fix ) {
                $attributes[ $key ]->set_options( $existing_options );
            }
            $product->set_attributes( $attributes );
            $product->save();
            return true;
        }
    }

    // Build a fresh local attribute (name must be lowercase "trovaprezzi"
    // exactly as Trovaprezzi's script expects)
    $attr = new WC_Product_Attribute();
    $attr->set_id( 0 ); // 0 = local attribute, never a taxonomy
    $attr->set_name( TM_ATTR_NAME );
    $attr->set_options( [ TM_ATTR_VALUE ] );
    $attr->set_position( count( $attributes ) );
    $attr->set_visible( false );
    $attr->set_variation( false );

    $attributes[ $key ] = $attr;

    $product->set_attributes( $attributes );
    $product->save();
    return true;
}

/**
 * Remove ONLY the Trovaprezzi attribute (local AND/OR legacy global
 * version), leaving everything else intact.
 */
function tm_remove_attribute( int $product_id ): bool {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return false;
    }

    $attributes = $product->get_attributes();
    $key        = sanitize_title( TM_ATTR_NAME );
    $changed    = false;

    if ( isset( $attributes[ $key ] ) ) {
        unset( $attributes[ $key ] );
        $changed = true;
    }
    if ( isset( $attributes['pa_trovaprezzi'] ) ) {
        unset( $attributes['pa_trovaprezzi'] );
        $changed = true;
    }

    if ( ! $changed ) {
        return true; // Already gone
    }

    $product->set_attributes( $attributes );
    $product->save();
    return true;
}

// ──────────────────────────────────────────────
// AJAX: toggle single product
// ──────────────────────────────────────────────
add_action( 'wp_ajax_tm_toggle', function () {
    check_ajax_referer( 'tm_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permessi insufficienti.' );
    }

    $product_id = intval( $_POST['product_id'] ?? 0 );
    $action_req = sanitize_text_field( $_POST['action_req'] ?? '' );

    if ( ! $product_id || ! in_array( $action_req, [ 'add', 'remove' ], true ) ) {
        wp_send_json_error( 'Parametri non validi.' );
    }

    $ok = $action_req === 'add'
        ? tm_add_attribute( $product_id )
        : tm_remove_attribute( $product_id );

    if ( $ok ) {
        wp_send_json_success( [
            'product_id' => $product_id,
            'published'  => tm_is_published( $product_id ),
        ] );
    } else {
        wp_send_json_error( 'Errore durante l\'aggiornamento del prodotto.' );
    }
} );

// ──────────────────────────────────────────────
// AJAX: bulk toggle
// ──────────────────────────────────────────────
add_action( 'wp_ajax_tm_bulk_toggle', function () {
    check_ajax_referer( 'tm_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permessi insufficienti.' );
    }

    $ids        = array_map( 'intval', $_POST['product_ids'] ?? [] );
    $action_req = sanitize_text_field( $_POST['action_req'] ?? '' );

    if ( empty( $ids ) || ! in_array( $action_req, [ 'add', 'remove' ], true ) ) {
        wp_send_json_error( 'Parametri non validi.' );
    }

    $results = [];
    foreach ( $ids as $id ) {
        $ok = $action_req === 'add'
            ? tm_add_attribute( $id )
            : tm_remove_attribute( $id );
        $results[] = [
            'product_id' => $id,
            'ok'         => $ok,
            'published'  => tm_is_published( $id ),
        ];
    }

    wp_send_json_success( $results );
} );

// ──────────────────────────────────────────────
// AJAX: scan & repair legacy "pa_trovaprezzi" attributes
// ──────────────────────────────────────────────
add_action( 'wp_ajax_tm_scan_legacy', function () {
    check_ajax_referer( 'tm_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permessi insufficienti.' );
    }

    global $wpdb;

    $diagnostics = [];

    // Check 1: does the taxonomy "pa_trovaprezzi" even exist as a registered
    // WooCommerce global attribute?
    $taxonomy_exists = taxonomy_exists( 'pa_trovaprezzi' );
    $diagnostics['taxonomy_registered'] = $taxonomy_exists;

    // Check 2: look in wp_term_taxonomy directly regardless of whether it's
    // currently registered in PHP (it might exist in DB from a past attempt
    // even if not currently active)
    $tax_row = $wpdb->get_row( $wpdb->prepare(
        "SELECT term_taxonomy_id, count FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s",
        'pa_trovaprezzi'
    ) );
    $diagnostics['taxonomy_row_found'] = (bool) $tax_row;
    $diagnostics['taxonomy_term_count'] = $tax_row ? (int) $tax_row->count : 0;

    $product_ids = [];
    if ( $tax_row ) {
        $product_ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT tr.object_id
             FROM {$wpdb->term_relationships} tr
             INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
             WHERE tt.taxonomy = %s",
            'pa_trovaprezzi'
        ) );
        $product_ids = array_map( 'intval', $product_ids );
    }

    // Check 3: also scan product meta for the local attribute that might be
    // malformed in other ways (e.g. stored as "Trovaprezzi" attribute key
    // but referencing a taxonomy id, or wrong casing/spacing in the name).
    // We sample up to 2000 products with the _product_attributes meta key
    // containing "trovaprezzi" (case-insensitive) to find anomalies.
    $meta_rows = $wpdb->get_results(
        "SELECT post_id, meta_value FROM {$wpdb->postmeta}
         WHERE meta_key = '_product_attributes'
         AND meta_value LIKE '%trovaprezzi%'
         LIMIT 2000"
    );

    $malformed_ids = [];
    foreach ( $meta_rows as $row ) {
        $attrs = @maybe_unserialize( $row->meta_value );
        if ( ! is_array( $attrs ) ) {
            continue;
        }
        foreach ( $attrs as $key => $data ) {
            $name_matches = stripos( $key, 'trovaprezzi' ) !== false;
            if ( ! $name_matches ) {
                continue;
            }
            // is_taxonomy flag in raw serialized format: 'is_taxonomy' => 1
            $is_tax = ! empty( $data['is_taxonomy'] );
            if ( $is_tax || $key !== 'trovaprezzi' ) {
                $malformed_ids[] = (int) $row->post_id;
            }
            // Also detect correct local attributes with wrong value case (e.g. "Pubblicato" instead of "pubblicato")
            if ( ! $is_tax && $key === 'trovaprezzi' && isset( $data['value'] ) ) {
                $value_str = (string) $data['value'];
                $values = array_map( 'trim', explode( '|', $value_str ) );
                foreach ( $values as $val ) {
                    if ( $val !== '' && strtolower( $val ) === strtolower( TM_ATTR_VALUE ) && $val !== TM_ATTR_VALUE ) {
                        $malformed_ids[] = (int) $row->post_id;
                        break;
                    }
                }
            }
        }
    }
    $malformed_ids = array_values( array_unique( $malformed_ids ) );

    // Merge both detection methods
    $all_ids = array_values( array_unique( array_merge( $product_ids, $malformed_ids ) ) );

    wp_send_json_success( [
        'count'       => count( $all_ids ),
        'ids'         => $all_ids,
        'diagnostics' => $diagnostics,
        'meta_scan_sample_size' => count( $meta_rows ),
    ] );
} );

add_action( 'wp_ajax_tm_repair_legacy', function () {
    check_ajax_referer( 'tm_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permessi insufficienti.' );
    }

    global $wpdb;

    $ids = array_map( 'intval', $_POST['product_ids'] ?? [] );
    if ( empty( $ids ) ) {
        wp_send_json_error( 'Nessun prodotto da riparare.' );
    }

    $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

    // 1) Fix uppercase VALUE via SQL (safe: same length 10)
    $wpdb->query( $wpdb->prepare(
        "UPDATE {$wpdb->postmeta}
         SET meta_value = REPLACE(meta_value, 's:10:\"Pubblicato\"', 's:10:\"pubblicato\"')
         WHERE meta_key = '_product_attributes' AND post_id IN ({$placeholders})",
        $ids
    ) );

    // 2) Fix uppercase NAME via SQL (safe: same length 11)
    $wpdb->query( $wpdb->prepare(
        "UPDATE {$wpdb->postmeta}
         SET meta_value = REPLACE(meta_value, 's:11:\"Trovaprezzi\"', 's:11:\"trovaprezzi\"')
         WHERE meta_key = '_product_attributes' AND post_id IN ({$placeholders})",
        $ids
    ) );

    // 3) Fix products with pa_trovaprezzi taxonomy (can't do via SQL — length differs)
    //    Use tm_add_attribute() which strips the global taxonomy and writes local attr
    $repaired_api = 0;
    foreach ( $ids as $id ) {
        if ( tm_has_legacy_global_attribute( $id ) ) {
            tm_add_attribute( $id );
            $repaired_api++;
        }
    }

    wc_delete_product_transients();

    wp_send_json_success( [
        'repaired'     => count( $ids ),
        'repaired_sql' => count( $ids ) - $repaired_api,
        'repaired_api' => $repaired_api,
    ] );
} );

// ──────────────────────────────────────────────
// AJAX: force-fix ALL products via SQL
// ──────────────────────────────────────────────
add_action( 'wp_ajax_tm_fix_all', function () {
    check_ajax_referer( 'tm_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permessi insufficienti.' );
    }

    global $wpdb;

    $affected = 0;
    $affected += (int) $wpdb->query(
        "UPDATE {$wpdb->postmeta}
         SET meta_value = REPLACE(meta_value, 's:10:\"Pubblicato\"', 's:10:\"pubblicato\"')
         WHERE meta_key = '_product_attributes' AND meta_value LIKE '%Pubblicato%'"
    );
    $affected += (int) $wpdb->query(
        "UPDATE {$wpdb->postmeta}
         SET meta_value = REPLACE(meta_value, 's:11:\"Trovaprezzi\"', 's:11:\"trovaprezzi\"')
         WHERE meta_key = '_product_attributes' AND meta_value LIKE '%Trovaprezzi%'"
    );

    // Clear WooCommerce cache so fresh data is read
    wc_delete_product_transients();

    wp_send_json_success( [ 'fixed' => $affected ] );
} );

// ──────────────────────────────────────────────
// Optimised ID lookup for attribute-filtered pagination
// ──────────────────────────────────────────────
function tm_get_filtered_ids( string $filter, string $search = '' ): array {
    global $wpdb;

    $search_condition = '';
    if ( $search !== '' ) {
        $like = '%' . $wpdb->esc_like( $search ) . '%';
        $search_condition = $wpdb->prepare(
            "AND (p.post_title LIKE %s OR EXISTS (
                SELECT 1 FROM {$wpdb->postmeta}
                WHERE post_id = p.ID AND meta_key = '_sku' AND meta_value LIKE %s
            ))",
            $like,
            $like
        );
    }

    if ( $filter === 'published' ) {
        // Local "trovaprezzi" attribute stored in _product_attributes
        // UNION with legacy pa_trovaprezzi taxonomy assignments
        $sql = "SELECT DISTINCT p.ID
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_product_attributes'
                WHERE p.post_type = 'product'
                  AND p.post_status = 'publish'
                  AND pm.meta_value LIKE '%trovaprezzi%pubblicato%'
                  {$search_condition}
                UNION
                SELECT DISTINCT tr.object_id
                FROM {$wpdb->term_relationships} tr
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
                WHERE tt.taxonomy = 'pa_trovaprezzi'
                  AND p.post_type = 'product'
                  AND p.post_status = 'publish'
                  {$search_condition}";

        return array_map( 'intval', $wpdb->get_col( $sql ) );
    }

    if ( $filter === 'unpublished' ) {
        $all_sql = "SELECT p.ID
                    FROM {$wpdb->posts} p
                    WHERE p.post_type = 'product'
                      AND p.post_status = 'publish'
                      {$search_condition}";

        $pub_sql = "SELECT DISTINCT p.ID
                    FROM {$wpdb->posts} p
                    INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_product_attributes'
                    WHERE p.post_type = 'product'
                      AND p.post_status = 'publish'
                      AND pm.meta_value LIKE '%trovaprezzi%pubblicato%'
                      {$search_condition}
                    UNION
                    SELECT DISTINCT tr.object_id
                    FROM {$wpdb->term_relationships} tr
                    INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                    INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
                    WHERE tt.taxonomy = 'pa_trovaprezzi'
                      AND p.post_type = 'product'
                      AND p.post_status = 'publish'
                      {$search_condition}";

        $all_ids = array_map( 'intval', $wpdb->get_col( $all_sql ) );
        $pub_ids = array_map( 'intval', $wpdb->get_col( $pub_sql ) );

        return array_values( array_diff( $all_ids, $pub_ids ) );
    }

    return [];
}

// ──────────────────────────────────────────────
// AJAX: load products (paginated)
// ──────────────────────────────────────────────
add_action( 'wp_ajax_tm_get_products', function () {
    check_ajax_referer( 'tm_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permessi insufficienti.' );
    }

    $page     = max( 1, intval( $_POST['page'] ?? 1 ) );
    $per_page = 50;
    $search   = sanitize_text_field( $_POST['search'] ?? '' );
    $filter   = sanitize_text_field( $_POST['filter'] ?? 'all' ); // all | published | unpublished

    if ( in_array( $filter, [ 'published', 'unpublished' ], true ) ) {
        $filtered_ids = tm_get_filtered_ids( $filter, $search );
        $total        = count( $filtered_ids );
        $pages        = max( 1, (int) ceil( $total / $per_page ) );
        $page_ids     = array_slice( $filtered_ids, ( $page - 1 ) * $per_page, $per_page );

        $products = [];
        if ( ! empty( $page_ids ) ) {
            $product_objects = wc_get_products( [
                'include' => $page_ids,
                'limit'   => count( $page_ids ),
                'orderby' => 'title',
                'order'   => 'ASC',
            ] );
            $by_id = [];
            foreach ( $product_objects as $p ) {
                $by_id[ $p->get_id() ] = $p;
            }
            foreach ( $page_ids as $id ) {
                if ( isset( $by_id[ $id ] ) ) {
                    $products[] = $by_id[ $id ];
                }
            }
        }
    } else {
        $args = [
            'status'   => 'publish',
            'limit'    => $per_page,
            'page'     => $page,
            'paginate' => true,
            'orderby'  => 'title',
            'order'    => 'ASC',
        ];
        if ( $search !== '' ) {
            $args['s'] = $search;
        }

        $result   = wc_get_products( $args );
        $products = $result->products;
        $total    = $result->total;
        $pages    = $result->max_num_pages;
    }

    $data = [];
    foreach ( $products as $product ) {
        $published = tm_is_published( $product->get_id() );

        $data[] = [
            'id'        => $product->get_id(),
            'name'      => $product->get_name(),
            'sku'       => $product->get_sku(),
            'price'     => wc_price( $product->get_price() ),
            'published' => $published,
            'edit_url'  => get_edit_post_link( $product->get_id(), 'raw' ),
            'thumb'     => get_the_post_thumbnail_url( $product->get_id(), 'thumbnail' ) ?: '',
        ];
    }

    wp_send_json_success( [
        'products'     => $data,
        'total'        => $total,
        'pages'        => $pages,
        'current_page' => $page,
    ] );
} );

// ──────────────────────────────────────────────
// Admin Page HTML
// ──────────────────────────────────────────────
function tm_render_page() {
    ?>
    <div class="wrap tm-wrap" id="tm-app">

        <div class="tm-header">
            <div class="tm-header-left">
                <h1 class="tm-title">
                    <span class="tm-logo">TP</span>
                    Trovaprezzi Manager
                </h1>
                <p class="tm-subtitle">Gestisci la visibilità dei prodotti nel feed Trovaprezzi</p>
            </div>
            <div class="tm-stats" id="tm-stats">
                <div class="tm-stat-card">
                    <span class="tm-stat-num" id="stat-published">—</span>
                    <span class="tm-stat-label">Nel feed</span>
                </div>
                <div class="tm-stat-card">
                    <span class="tm-stat-num" id="stat-total">—</span>
                    <span class="tm-stat-label">Totale prodotti</span>
                </div>
            </div>
        </div>

        <div class="tm-repair-banner" id="tm-repair-banner">
            <div class="tm-repair-text" id="tm-repair-text">
                Verifica in corso del formato dell'attributo Trovaprezzi su tutti i prodotti…
            </div>
            <div class="tm-repair-actions">
                <button class="tm-btn tm-btn-secondary" id="tm-scan-btn">🔍 Verifica ora</button>
                <button class="tm-btn tm-btn-add" id="tm-repair-btn" style="display:none;">🔧 Ripara automaticamente</button>
                <button class="tm-btn tm-btn-warning" id="tm-fix-all-btn">⚡ Correggi tutti i valori</button>
            </div>
        </div>

        <div class="tm-toolbar">
            <div class="tm-toolbar-left">
                <input
                    type="text"
                    id="tm-search"
                    class="tm-search"
                    placeholder="🔍  Cerca per nome o SKU…"
                    autocomplete="off"
                />
                <div class="tm-filter-tabs">
                    <button class="tm-tab active" data-filter="all">Tutti</button>
                    <button class="tm-tab" data-filter="published">Nel feed</button>
                    <button class="tm-tab" data-filter="unpublished">Non nel feed</button>
                </div>
            </div>
            <div class="tm-toolbar-right">
                <span class="tm-selected-count" id="tm-selected-count"></span>
                <button class="tm-btn tm-btn-add" id="bulk-add" disabled>
                    ＋ Aggiungi selezionati al feed
                </button>
                <button class="tm-btn tm-btn-remove" id="bulk-remove" disabled>
                    ✕ Rimuovi selezionati dal feed
                </button>
            </div>
        </div>

        <div class="tm-table-wrapper">
            <table class="tm-table" id="tm-table">
                <thead>
                    <tr>
                        <th class="tm-th-check">
                            <input type="checkbox" id="select-all" title="Seleziona tutto">
                        </th>
                        <th>Prodotto</th>
                        <th>SKU</th>
                        <th>Prezzo</th>
                        <th>Stato feed</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody id="tm-tbody">
                    <tr><td colspan="6" class="tm-loading">Caricamento prodotti…</td></tr>
                </tbody>
            </table>
        </div>

        <div class="tm-pagination" id="tm-pagination"></div>

        <div class="tm-toast" id="tm-toast"></div>
    </div>
    <?php
}

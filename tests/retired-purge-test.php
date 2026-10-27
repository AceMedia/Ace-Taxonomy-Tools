<?php
// Standalone: removing a post from a retired term purges that archive. Run: php8.4 tests/retired-purge-test.php
define( 'ABSPATH', __DIR__ . '/' ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['purged'] = array();
class WP_Post { public $post_status = 'publish'; }
class WP_Term { public $term_id; public $taxonomy; public function __construct( $id, $tax ) { $this->term_id = $id; $this->taxonomy = $tax; } }
class Ace_Taxonomy_Tools { const RETIRED_META = '_ace_retired'; public static function retired_taxonomies() { return array( 'post_tag' ); } }
function add_action( $hook, $cb = null ) { if ( 'ace_redis_cache_purge_url' === $hook ) {} }
function add_filter( ...$a ) {}
function do_action( $hook, $url = '' ) { if ( 'ace_redis_cache_purge_url' === $hook ) { $GLOBALS['purged'][] = $url; } }
function apply_filters( $hook, $value ) { return $value; }
function wp_is_post_revision( $id ) { return false; }
function get_term( $t ) { return $t; }
function get_term_by( $field, $tt_id, $tax ) { return new WP_Term( $tt_id, $tax ); }
function get_term_meta( $id, $key, $single ) { return in_array( $id, array( 10, 11 ), true ); } // 10 and 11 are retired
function get_term_link( $term ) { return 'https://example.test/tag/' . $term->term_id . '/'; }
function get_the_terms( $id, $tax ) { return array_map( function ( $t ) use ( $tax ) { return new WP_Term( $t, $tax ); }, $GLOBALS['current'] ); }
function is_wp_error( $x ) { return false; }
require dirname( __DIR__ ) . '/includes/class-ace-taxonomy-tools-retired.php';
$class  = new ReflectionClass( 'Ace_Taxonomy_Tools_Retired' );
$r      = $class->newInstanceWithoutConstructor();
function check( $ok, $m ) { if ( ! $ok ) { fwrite( STDERR, "FAIL $m\n" ); exit( 1 ); } echo "PASS $m\n"; }

// Post 5 leaves retired tag 10 and keeps 12 (not retired).
$r->on_set_terms( 5, array(), array( 12 ), 'post_tag', false, array( 10, 12 ) );
check( $GLOBALS['purged'] === array( 'https://example.test/tag/10/' ), 'removing a post from a retired term purges that archive' );

// Adding retired tag 11 still purges, through both hooks as before.
$GLOBALS['purged'] = array();
$r->on_set_terms( 5, array(), array( 11, 12 ), 'post_tag', false, array( 12 ) );
check( $GLOBALS['purged'] === array( 'https://example.test/tag/11/' ), 'adding a retired term purges its archive' );
$GLOBALS['purged'] = array(); $GLOBALS['current'] = array( 11, 12 );
$r->on_post_save( 5, new WP_Post() );
check( $GLOBALS['purged'] === array( 'https://example.test/tag/11/' ), 'saving a post in a retired term still purges as today' );

$GLOBALS['purged'] = array();
$r->on_set_terms( 5, array(), array( 10 ), 'category', false, array() );
check( $GLOBALS['purged'] === array(), 'taxonomies without retirement are ignored' );

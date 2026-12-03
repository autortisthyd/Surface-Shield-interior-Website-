<?php
/**
 * Smoke test for the surfaceshield-warranty plugin. Run on the server:
 *   wp eval-file qa-smoke.php setup    → creates ZZQA place + install, prints contact|reference
 *   wp eval-file qa-smoke.php cleanup  → deletes every ZZQA record
 * Asserts the desk's save rules on the way. Never touches non-ZZQA data.
 */

$mode = isset( $args[0] ) ? $args[0] : 'setup';
$ok   = function ( $cond, $what ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: $what\n" );
		exit( 1 );
	}
	echo "ok  $what\n";
};

if ( 'cleanup' === $mode ) {
	foreach ( get_posts( array( 'post_type' => 'ssi_install', 'post_status' => 'any', 'numberposts' => -1, 's' => 'ZZQA' ) ) as $p ) {
		wp_delete_post( $p->ID, true );
	}
	foreach ( get_terms( array( 'taxonomy' => 'ssi_place', 'hide_empty' => false, 'search' => 'ZZQA', 'orderby' => 'parent', 'order' => 'DESC' ) ) as $t ) {
		wp_delete_term( $t->term_id, 'ssi_place' );
	}
	echo "cleaned\n";
	return;
}

$loc  = wp_insert_term( 'ZZQA City', 'ssi_place' );
$co   = wp_insert_term( 'ZZQA Studio', 'ssi_place', array( 'parent' => $loc['term_id'] ) );
$base = array(
	'id' => 0, 'name' => 'ZZQA Customer', 'email' => '', 'phone' => '98765 43210', 'reference' => '',
	'product' => 'Surface shield', 'years' => '5', 'fit_date' => current_time( 'Y-m-d' ),
	'bill' => '5971', 'address' => 'H1001 Test Towers, Hyderabad.', 'coverage' => 'Dining table total 17.06 sqft.',
	'place' => $co['term_id'], 'remark' => '',
);

$ok( is_string( ssi_desk_save( array( 'years' => '' ) + $base, null ) ), 'missing warranty years is refused' );
$ok( is_string( ssi_desk_save( array( 'years' => '11' ) + $base, null ) ), '11 years is refused' );
$ok( is_string( ssi_desk_save( array( 'product' => '' ) + $base, null ) ), 'missing product is refused' );
$ok( is_string( ssi_desk_save( array( 'phone' => '' ) + $base, null ) ), 'no email and no phone is refused' );

$id = ssi_desk_save( $base, null );
$ok( is_int( $id ), 'valid installation saves' );
$w = ssi_warranty_for( get_post( $id ) );
$ok( 5 === $w['years'] && $w['active'], 'stored 5 years, active' );
$ok( 1 === preg_match( '/^SPF-\d{8}-\d+$/', $w['reference'] ), 'blank card no becomes SPF-ddmmyyyy-N: ' . $w['reference'] );
$ok( '5971' === $w['bill'] && 'ZZQA Studio — ZZQA City' === $w['location'], 'bill and company — location kept' );
$ok( 1 === preg_match( '#^\d\d/\d\d/\d{4}$#', $w['fit_date'] ), 'dates read dd/mm/yyyy: ' . $w['fit_date'] );
$ok( null !== ssi_warranty_lookup( '+91 98765 43210', $w['reference'] ), 'lookup by phone + reference' );
$ok( null === ssi_warranty_lookup( '9999999999', $w['reference'] ), 'wrong phone finds nothing' );
$ok( is_string( ssi_desk_save( array( 'reference' => $w['reference'] ) + $base, null ) ), 'duplicate reference is refused' );

$rows = array(
	array( 'Customer Name', 'Phone Number', 'Product Name', 'Warranty years', 'Date of Installation', 'Bill Amount', 'Company' ),
	array( 'ZZQA Import', '9876500000', 'Matte film', "5 year's", '25/09/2026', '4500', 'ZZQA Studio' ),
	array( 'ZZQA Bad', '9876500001', 'Matte film', 'lifetime', '25/09/2026', '', 'ZZQA Studio' ),
);
$im = ssi_import_installs( $rows );
$ok( 1 === $im['added'] && 1 === count( $im['errors'] ), 'import adds the good row and rejects bad years' );

echo '9876543210|' . $w['reference'] . "\n";

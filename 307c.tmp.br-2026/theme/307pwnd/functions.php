<?php
/**
 * 307pwnd theme functions.
 *
 * Purely presentational. The site's vulnerability comes from WordPress core 7.0
 * itself (WP2Shell), not from anything in this theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'automatic-feed-links' );
	register_nav_menus( array( 'topo' => 'Menu do topo' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$ver = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pwnd', get_stylesheet_uri(), array(), $ver );
	wp_enqueue_script( 'pwnd', get_template_directory_uri() . '/js/pwnd.js', array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

/** Return "=====" the same width as $text, like the 307c site's headings. */
function pwnd_underline( $text ) {
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( wp_strip_all_tags( $text ) ) : strlen( wp_strip_all_tags( $text ) );
	return str_repeat( '=', max( 3, min( $len, 80 ) ) );
}

/** "307PWND.PAS"-style file name for the window title bar. */
function pwnd_window_title() {
	if ( is_singular() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		$name = strtoupper( substr( preg_replace( '/[^a-z0-9]/i', '', (string) $slug ), 0, 8 ) );
		return ( $name ? $name : 'SEMNOME' ) . '.PAS';
	}
	if ( is_search() ) {
		return 'GREP.EXE';
	}
	if ( is_category() || is_tag() ) {
		return strtoupper( substr( preg_replace( '/[^a-z0-9]/i', '', single_term_title( '', false ) ), 0, 8 ) ) . '.LST';
	}
	if ( is_404() ) {
		return 'ERRO404.LOG';
	}
	return '307PWND.PAS';
}

/** Fallback top menu if no menu is assigned. */
function pwnd_fallback_menu() {
	echo '<ul>';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">Home</a></li>';
	foreach ( get_pages( array( 'sort_column' => 'menu_order', 'parent' => 0 ) ) as $p ) {
		echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></li>';
	}
	echo '</ul>';
}

/** Small fun "threat level" shown in the footer, rotating per page load. */
function pwnd_threat_level() {
	$levels = array(
		'DEFCON 5 (cafe)',
		'DEFCON 4 (cafe frio)',
		'DEFCON 3 (sem cafe)',
		'AMARELO (alguem clicou no link)',
		'VERDE (o SIEM ta desligado)',
	);
	return $levels[ array_rand( $levels ) ];
}

add_filter( 'excerpt_more', function () {
	return '...';
} );
add_filter( 'excerpt_length', function () {
	return 40;
} );

/** ASCII banner for the blog home. */
function pwnd_banner() {
	return <<<'ASCII'
 _____   ___   _____                              _
|___ /  / _ \ |___  | _ __  __      __ _ __    __| |
  |_ \ | | | |   / / | '_ \ \ \ /\ / /| '_ \  / _` |
 ___) || |_| |  / /  | |_) | \ V  V / | | | || (_| |
|____/  \___/  /_/   | .__/   \_/\_/  |_| |_| \__,_|
                     |_|
ASCII;
}

/**
 * Local profile photos (easter egg). Keyed by user_login; the file lives in
 * the theme's img/ folder, so no Gravatar request is ever made for them.
 */
function pwnd_local_avatars() {
	return array(
		'antizes.namorals'  => 'img/antizes-namorals.jpg',
		'fernando.nomercys' => 'img/fernando-nomercys.jpg',
	);
}

/** Local avatar URL for a user id, email, WP_User, WP_Post or WP_Comment, or ''. */
function pwnd_local_avatar_url( $id_or_email ) {
	$user = false;
	if ( $id_or_email instanceof WP_Comment ) {
		$user = $id_or_email->user_id ? get_user_by( 'id', $id_or_email->user_id ) : get_user_by( 'email', $id_or_email->comment_author_email );
	} elseif ( $id_or_email instanceof WP_User ) {
		$user = $id_or_email;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$user = get_user_by( 'id', $id_or_email->post_author );
	} elseif ( is_numeric( $id_or_email ) ) {
		$user = get_user_by( 'id', (int) $id_or_email );
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	}
	$map = pwnd_local_avatars();
	if ( ! $user || ! isset( $map[ $user->user_login ] ) || ! file_exists( get_template_directory() . '/' . $map[ $user->user_login ] ) ) {
		return '';
	}
	return get_template_directory_uri() . '/' . $map[ $user->user_login ];
}

// Admin, admin bar, REST API avatar_urls and comments all go through this.
add_filter( 'pre_get_avatar_data', function ( $args, $id_or_email ) {
	$url = pwnd_local_avatar_url( $id_or_email );
	if ( $url ) {
		$args['url']           = $url;
		$args['found_avatar']  = true;
	}
	return $args;
}, 10, 2 );

// On the public site only people with a local photo get an avatar: no
// Gravatar "mystery man" for everyone else (and no internet needed on stage).
add_filter( 'get_avatar', function ( $html, $id_or_email ) {
	if ( is_admin() || pwnd_local_avatar_url( $id_or_email ) ) {
		return $html;
	}
	return '';
}, 10, 2 );

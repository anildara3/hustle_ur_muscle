<?php
/**
 * Theme Helper Functions (ACF Free safe wrappers + URL & Image utilities)
 *
 * @package HustleUrMuscle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the Front Page ID safely.
 */
function hum_get_front_page_id() {
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id > 0 ) {
		return $front_id;
	}
	$home_page = get_page_by_path( 'home' );
	return $home_page instanceof WP_Post ? (int) $home_page->ID : 0;
}

/**
 * Safely retrieve an ACF field or post meta value with a default fallback.
 */
function hum_get_field( $selector, $post_id = false, $default = '' ) {
	$target_id = $post_id ? $post_id : get_the_ID();
	$val       = null;

	if ( function_exists( 'get_field' ) ) {
		$val = get_field( $selector, $target_id );
	} elseif ( $target_id ) {
		$val = get_post_meta( $target_id, $selector, true );
	}

	if ( null === $val || '' === $val || ( is_array( $val ) && empty( $val ) ) ) {
		return $default;
	}

	return $val;
}

/**
 * Retrieve a boolean ACF field with a default value when unset.
 */
function hum_get_bool_field( $selector, $post_id = false, $default = false ) {
	$target_id = $post_id ? $post_id : get_the_ID();
	if ( ! $target_id ) {
		return $default;
	}

	$raw = get_post_meta( $target_id, $selector, true );
	if ( '' === $raw ) {
		return $default;
	}

	return (bool) (int) $raw || true === $raw || '1' === $raw;
}

/**
 * Safely resolve an ACF image field (array, ID, or URL) with theme asset fallback.
 */
function hum_get_image_url( $selector, $post_id = false, $default_relative = '', $size = 'full' ) {
	$val = hum_get_field( $selector, $post_id, '' );

	if ( is_array( $val ) && ! empty( $val['url'] ) ) {
		return $val['url'];
	}
	if ( is_numeric( $val ) && (int) $val > 0 ) {
		$src = wp_get_attachment_image_url( (int) $val, $size );
		if ( $src ) {
			return $src;
		}
	}
	if ( is_string( $val ) && '' !== trim( $val ) ) {
		return $val;
	}

	return $default_relative ? get_template_directory_uri() . '/' . ltrim( $default_relative, '/' ) : '';
}

/**
 * Retrieve global site option: Front Page ACF field -> Customizer -> Default.
 */
function hum_get_site_setting( $acf_key, $customizer_key, $default = '' ) {
	$front_id = hum_get_front_page_id();
	if ( $front_id > 0 && $acf_key ) {
		$acf_val = hum_get_field( $acf_key, $front_id, '' );
		if ( '' !== $acf_val ) {
			return $acf_val;
		}
	}

	if ( $customizer_key ) {
		$mod = get_theme_mod( $customizer_key, '' );
		if ( '' !== $mod ) {
			return $mod;
		}
	}

	return $default;
}

/**
 * Backward-compatible alias for templates using hustleurmuscle_get_option().
 */
function hustleurmuscle_get_option( $key, $default = '' ) {
	$map = array(
		'hum_phone'         => 'site_phone',
		'hum_email'         => 'site_email',
		'hum_whatsapp_url'  => 'site_whatsapp_url',
		'hum_instagram_url' => 'site_instagram_url',
		'hum_facebook_url'  => 'site_facebook_url',
		'hum_twitter_url'   => 'site_twitter_url',
		'hum_youtube_url'   => 'site_youtube_url',
		'hum_reel_1'        => 'site_reel_1',
		'hum_reel_2'        => 'site_reel_2',
		'hum_reel_3'        => 'site_reel_3',
		'hum_reel_4'        => 'site_reel_4',
		'hum_reel_5'        => 'site_reel_5',
		'hum_reel_6'        => 'site_reel_6',
	);

	$acf_key = isset( $map[ $key ] ) ? $map[ $key ] : '';
	return hum_get_site_setting( $acf_key, $key, $default );
}

/**
 * Get URL for a theme page by slug or assigned template.
 */
function hustleurmuscle_get_page_url( $slugs, $fallback_path = '' ) {
	if ( ! is_array( $slugs ) ) {
		$slugs = array( $slugs );
	}

	foreach ( $slugs as $slug ) {
		if ( 'blog' === $slug ) {
			$posts_page_id = (int) get_option( 'page_for_posts' );
			if ( $posts_page_id > 0 ) {
				return get_permalink( $posts_page_id );
			}
		}

		$page = get_page_by_path( $slug );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			return get_permalink( $page->ID );
		}
	}

	$template_map = array(
		'about'            => 'page-about.php',
		'programs'         => 'page-programs.php',
		'program-single'   => 'page-program-single.php',
		'gallery'          => 'page-gallery.php',
		'faqs'             => 'page-faqs.php',
		'contact'          => 'page-contact.php',
		'privacy-policy'   => 'page-privacy-policy.php',
		'terms-conditions' => 'page-terms-conditions.php',
	);

	foreach ( $slugs as $slug ) {
		if ( isset( $template_map[ $slug ] ) ) {
			$pages = get_pages(
				array(
					'meta_key'   => '_wp_page_template',
					'meta_value' => $template_map[ $slug ],
					'number'     => 1,
				)
			);
			if ( ! empty( $pages ) ) {
				return get_permalink( $pages[0]->ID );
			}
		}
	}

	return home_url( $fallback_path ? '/' . ltrim( $fallback_path, '/' ) : '/' );
}

/**
 * Split multi-line textarea into clean non-empty array of lines.
 */
function hum_split_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', $lines ) ) );
}

/**
 * Estimated reading time for blog posts.
 */
function hustleurmuscle_reading_time( $post_id = null ) {
	$content    = get_post_field( 'post_content', $post_id ? $post_id : get_the_ID() );
	$word_count = str_word_count( wp_strip_all_tags( $content ) );
	$minutes    = max( 1, (int) ceil( $word_count / 200 ) );
	return $minutes . ' MIN READ';
}

/**
 * Get the active published CPT post ID (cached per request, lowest menu_order then latest).
 */
function hum_get_active_cpt_id( $post_type ) {
	static $cache = array();
	if ( isset( $cache[ $post_type ] ) ) {
		return $cache[ $post_type ];
	}

	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'fields'         => 'ids',
		)
	);

	$cache[ $post_type ] = ! empty( $posts ) ? (int) $posts[0] : 0;
	return $cache[ $post_type ];
}

/**
 * Get the active published Header CPT post ID.
 */
function hum_get_active_header_id() {
	return hum_get_active_cpt_id( 'hum_header' );
}

/**
 * Get the active published Footer CPT post ID.
 */
function hum_get_active_footer_id() {
	return hum_get_active_cpt_id( 'hum_footer' );
}

/**
 * Retrieve an optional CPT field (respects intentional blank values once set on the CPT).
 */
function hum_get_cpt_optional_field( $selector, $post_id, $fallback = '' ) {
	if ( $post_id > 0 && metadata_exists( 'post', $post_id, $selector ) ) {
		return hum_get_field( $selector, $post_id, '' );
	}
	return $fallback;
}

/**
 * Backward-compatible wrapper for optional Footer CPT fields.
 */
function hum_get_footer_optional_field( $selector, $footer_id, $fallback = '' ) {
	return hum_get_cpt_optional_field( $selector, $footer_id, $fallback );
}

/**
 * Resolve relative paths (e.g. /about/) against home_url(), keeping anchors and full URLs intact.
 */
function hum_resolve_theme_url( $raw_url ) {
	$url = trim( (string) $raw_url );
	if ( '' === $url ) {
		return '';
	}
	if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
		return home_url( $url );
	}
	return $url;
}

/**
 * Parse "Label | URL" lines from the Footer Quick Links textarea.
 */
function hum_parse_footer_links( $raw_text ) {
	$parsed = array();
	foreach ( hum_split_lines( $raw_text ) as $line ) {
		$parts = explode( '|', $line, 2 );
		$label = trim( $parts[0] );
		$url   = isset( $parts[1] ) ? hum_resolve_theme_url( $parts[1] ) : home_url( '/' );
		if ( '' !== $label && '' !== $url ) {
			$parsed[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	return $parsed;
}

/**
 * Safely resolve an ACF file field (array, ID, or URL) to a file URL.
 */
function hum_get_file_url( $selector, $post_id = false ) {
	$val = hum_get_field( $selector, $post_id, '' );
	if ( is_array( $val ) && ! empty( $val['url'] ) ) {
		return $val['url'];
	}
	if ( is_numeric( $val ) && (int) $val > 0 ) {
		$url = wp_get_attachment_url( (int) $val );
		return $url ? $url : '';
	}
	return ( is_string( $val ) && '' !== trim( $val ) ) ? trim( $val ) : '';
}

/**
 * Parse a video URL or media file into an embed type (mp4, iframe, instagram, external).
 */
function hum_parse_video_embed( $raw_url ) {
	$url = trim( (string) $raw_url );
	if ( '' === $url ) {
		return array(
			'type'            => 'none',
			'src'             => '',
			'permalink'       => '',
			'poster_fallback' => '',
		);
	}

	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	if ( in_array( $ext, array( 'mp4', 'webm', 'mov', 'm4v', 'ogg' ), true ) ) {
		return array(
			'type'            => 'mp4',
			'src'             => $url,
			'permalink'       => $url,
			'poster_fallback' => '',
		);
	}

	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m ) ) {
		return array(
			'type'            => 'iframe',
			'src'             => 'https://www.youtube.com/embed/' . $m[1] . '?autoplay=1&rel=0',
			'permalink'       => $url,
			'poster_fallback' => 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg',
		);
	}

	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~i', $url, $m ) ) {
		return array(
			'type'            => 'iframe',
			'src'             => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1',
			'permalink'       => $url,
			'poster_fallback' => '',
		);
	}

	if ( preg_match( '~instagram\.com/(?:[^/]+/)?(reel|reels|p|tv)/([A-Za-z0-9_-]+)~i', $url, $m ) ) {
		$kind = strtolower( $m[1] );
		if ( 'reels' === $kind ) {
			$kind = 'reel';
		}
		return array(
			'type'            => 'instagram',
			'src'             => 'https://www.instagram.com/' . $kind . '/' . $m[2] . '/embed/',
			'permalink'       => $url,
			'poster_fallback' => '',
		);
	}

	return array(
		'type'            => 'external',
		'src'             => $url,
		'permalink'       => $url,
		'poster_fallback' => '',
	);
}

/**
 * Fetch and locally cache a remote video thumbnail (Instagram / Vimeo) for Gallery items.
 */
function hum_fetch_remote_video_thumbnail( $post_id, $raw_url, $force = false ) {
	$url = trim( (string) $raw_url );
	if ( ! $post_id || '' === $url ) {
		return 0;
	}

	$url_hash  = md5( $url );
	$cached_id = (int) get_post_meta( $post_id, '_hum_auto_thumb_id', true );
	$last_hash = (string) get_post_meta( $post_id, '_hum_auto_thumb_url_hash', true );

	if ( $cached_id > 0 && $last_hash === $url_hash && wp_attachment_is_image( $cached_id ) ) {
		return $cached_id;
	}

	$transient_key = 'hum_gal_thumb_try_' . (int) $post_id;
	if ( ! $force && get_transient( $transient_key ) === $url_hash ) {
		return 0;
	}

	$embed      = hum_parse_video_embed( $url );
	$remote_img = '';
	$req_args   = array(
		'timeout' => 5,
		'headers' => array(
			'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
			'Accept-Language' => 'en-US,en;q=0.9',
		),
	);

	if ( 'instagram' === $embed['type'] ) {
		$res = wp_remote_get( $embed['src'], $req_args );
		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$body = (string) wp_remote_retrieve_body( $res );
			if ( preg_match( '/<img[^>]+class=["\'][^"\']*EmbeddedMediaImage[^"\']*["\'][^>]+src=["\']([^"\']+)/i', $body, $m )
				|| preg_match( '/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)/i', $body, $m )
				|| preg_match( '/"display_url":"([^"]+)"/i', $body, $m ) ) {
				$remote_img = html_entity_decode( stripcslashes( $m[1] ), ENT_QUOTES, 'UTF-8' );
			}
		}
	} elseif ( 'iframe' === $embed['type'] && false !== stripos( $url, 'vimeo.com' ) ) {
		$res = wp_remote_get( 'https://vimeo.com/api/oembed.json?url=' . rawurlencode( $url ), $req_args );
		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( ! empty( $data['thumbnail_url'] ) ) {
				$remote_img = $data['thumbnail_url'];
			}
		}
	}

	if ( '' === $remote_img ) {
		set_transient( $transient_key, $url_hash, 15 * MINUTE_IN_SECONDS );
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp_file = download_url( $remote_img, 8 );
	if ( is_wp_error( $tmp_file ) ) {
		set_transient( $transient_key, $url_hash, 15 * MINUTE_IN_SECONDS );
		return 0;
	}

	$file_array = array(
		'name'     => 'gallery-video-' . (int) $post_id . '.jpg',
		'tmp_name' => $tmp_file,
	);
	$attach_id  = media_handle_sideload( $file_array, $post_id, get_the_title( $post_id ) );
	if ( is_wp_error( $attach_id ) ) {
		@unlink( $tmp_file );
		set_transient( $transient_key, $url_hash, 15 * MINUTE_IN_SECONDS );
		return 0;
	}

	update_post_meta( $post_id, '_hum_auto_thumb_id', (int) $attach_id );
	update_post_meta( $post_id, '_hum_auto_thumb_url_hash', $url_hash );
	delete_transient( $transient_key );

	return (int) $attach_id;
}

/**
 * Automatically cache remote video thumbnail when a Gallery Item is saved in WP Admin.
 */
function hum_sync_gallery_video_thumbnail_on_save( $post_id ) {
	if ( ! is_numeric( $post_id ) || 'hum_gallery' !== get_post_type( (int) $post_id ) ) {
		return;
	}

	$post_id = (int) $post_id;
	if ( 'video' !== hum_get_field( 'gallery_media_type', $post_id, 'photo' ) ) {
		return;
	}

	if ( has_post_thumbnail( $post_id ) || '' !== hum_get_image_url( 'gallery_photo', $post_id, '' ) ) {
		return;
	}

	$video_url = hum_get_field( 'gallery_video_url', $post_id, '' );
	if ( $video_url ) {
		hum_fetch_remote_video_thumbnail( $post_id, $video_url, true );
	}
}
add_action( 'acf/save_post', 'hum_sync_gallery_video_thumbnail_on_save', 20 );

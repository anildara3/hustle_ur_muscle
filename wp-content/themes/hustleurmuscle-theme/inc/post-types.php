<?php
/**
 * Custom Post Types Registration (Hero Slides, Programs, Testimonials, FAQs, Trainers, Gallery, Header, Footer)
 *
 * @package HustleUrMuscle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register all theme Custom Post Types uniformly from one config table.
 */
function hum_register_custom_post_types() {
	$post_types = array(
		'hum_slide'       => array(
			'singular'  => 'Hero Slide',
			'plural'    => 'Hero Slides',
			'icon'      => 'dashicons-images-alt2',
			'position'  => 21,
			'supports'  => array( 'title', 'thumbnail', 'page-attributes' ),
			'publicly'  => false,
			'has_archive' => false,
			'slug'      => '',
		),
		'hum_program'     => array(
			'singular'  => 'Program',
			'plural'    => 'Programs',
			'icon'      => 'dashicons-awards',
			'position'  => 22,
			'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			'publicly'  => true,
			'has_archive' => false,
			'slug'      => 'training-program',
		),
		'hum_testimonial' => array(
			'singular'  => 'Testimonial',
			'plural'    => 'Testimonials',
			'icon'      => 'dashicons-format-quote',
			'position'  => 23,
			'supports'  => array( 'title', 'thumbnail', 'page-attributes' ),
			'publicly'  => false,
			'has_archive' => false,
			'slug'      => '',
		),
		'hum_faq'         => array(
			'singular'  => 'FAQ',
			'plural'    => 'FAQs',
			'icon'      => 'dashicons-editor-help',
			'position'  => 24,
			'supports'  => array( 'title', 'editor', 'page-attributes' ),
			'publicly'  => false,
			'has_archive' => false,
			'slug'      => '',
		),
		'hum_trainer'     => array(
			'singular'  => 'Trainer',
			'plural'    => 'Team Trainers',
			'icon'      => 'dashicons-groups',
			'position'  => 25,
			'supports'  => array( 'title', 'thumbnail', 'page-attributes' ),
			'publicly'  => false,
			'has_archive' => false,
			'slug'      => '',
		),
		'hum_gallery'     => array(
			'singular'    => 'Gallery Item',
			'plural'      => 'Gallery Items',
			'menu_name'   => 'Gallery',
			'icon'        => 'dashicons-format-gallery',
			'position'    => 26,
			'supports'    => array( 'title', 'thumbnail', 'page-attributes' ),
			'publicly'    => false,
			'has_archive' => false,
			'slug'        => '',
		),
		'hum_header'      => array(
			'singular'    => 'Header',
			'plural'      => 'Headers',
			'menu_name'   => 'Header',
			'icon'        => 'dashicons-table-row-before',
			'position'    => 27,
			'supports'    => array( 'title', 'page-attributes' ),
			'publicly'    => false,
			'has_archive' => false,
			'slug'        => '',
		),
		'hum_footer'      => array(
			'singular'    => 'Footer',
			'plural'      => 'Footers',
			'menu_name'   => 'Footer',
			'icon'        => 'dashicons-layout',
			'position'    => 28,
			'supports'    => array( 'title', 'page-attributes' ),
			'publicly'    => false,
			'has_archive' => false,
			'slug'        => '',
		),
		'hum_inquiry'     => array(
			'singular'    => 'Inquiry',
			'plural'      => 'Inquiries',
			'menu_name'   => 'Inquiries',
			'icon'        => 'dashicons-email-alt',
			'position'    => 29,
			'supports'    => array( 'title', 'editor' ),
			'publicly'    => false,
			'has_archive' => false,
			'slug'        => '',
		),
	);

	foreach ( $post_types as $post_type => $cfg ) {
		$menu_name = isset( $cfg['menu_name'] ) ? $cfg['menu_name'] : $cfg['plural'];
		$labels    = array(
			'name'               => $cfg['plural'],
			'singular_name'      => $cfg['singular'],
			'menu_name'          => $menu_name,
			'name_admin_bar'     => $cfg['singular'],
			'add_new'            => 'Add New',
			'add_new_item'       => 'Add New ' . $cfg['singular'],
			'new_item'           => 'New ' . $cfg['singular'],
			'edit_item'          => 'Edit ' . $cfg['singular'],
			'view_item'          => 'View ' . $cfg['singular'],
			'all_items'          => 'All ' . $cfg['plural'],
			'search_items'       => 'Search ' . $cfg['plural'],
			'not_found'          => 'No ' . strtolower( $cfg['plural'] ) . ' found.',
			'not_found_in_trash' => 'No ' . strtolower( $cfg['plural'] ) . ' found in Trash.',
		);

		$args = array(
			'labels'             => $labels,
			'public'             => $cfg['publicly'],
			'publicly_queryable' => $cfg['publicly'],
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => $cfg['publicly'],
			'rewrite'            => $cfg['slug'] ? array( 'slug' => $cfg['slug'] ) : false,
			'capability_type'    => 'post',
			'has_archive'        => $cfg['has_archive'],
			'hierarchical'       => false,
			'menu_position'      => $cfg['position'],
			'menu_icon'          => $cfg['icon'],
			'supports'           => $cfg['supports'],
			'show_in_rest'       => true,
		);

		register_post_type( $post_type, $args );
	}

	register_taxonomy(
		'hum_gallery_cat',
		array( 'hum_gallery' ),
		array(
			'labels'            => array(
				'name'          => 'Gallery Categories',
				'singular_name' => 'Gallery Category',
				'menu_name'     => 'Categories',
				'all_items'     => 'All Categories',
				'edit_item'     => 'Edit Category',
				'add_new_item'  => 'Add New Gallery Category',
				'new_item_name' => 'New Gallery Category Name',
				'search_items'  => 'Search Categories',
			),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => false,
		)
	);
}
add_action( 'init', 'hum_register_custom_post_types' );

/**
 * Custom admin columns for Dashboard -> Inquiries (hum_inquiry CPT).
 */
function hum_inquiry_admin_columns( $columns ) {
	return array(
		'cb'          => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'title'       => 'Lead / Form',
		'inq_phone'   => 'Phone',
		'inq_email'   => 'Email',
		'inq_goal'    => 'Program / Goal',
		'inq_details' => 'Time / City',
		'inq_mail'    => 'Email Delivery',
		'date'        => 'Date',
	);
}
add_filter( 'manage_hum_inquiry_posts_columns', 'hum_inquiry_admin_columns' );

function hum_inquiry_admin_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'inq_phone':
			echo esc_html( (string) get_post_meta( $post_id, '_hum_inq_phone', true ) );
			break;
		case 'inq_email':
			echo esc_html( (string) get_post_meta( $post_id, '_hum_inq_email', true ) );
			break;
		case 'inq_goal':
			$g = (string) get_post_meta( $post_id, '_hum_inq_goal', true );
			echo esc_html( $g ? $g : '—' );
			break;
		case 'inq_details':
			$parts = array_filter(
				array(
					(string) get_post_meta( $post_id, '_hum_inq_time', true ),
					(string) get_post_meta( $post_id, '_hum_inq_city', true ),
				)
			);
			echo esc_html( ! empty( $parts ) ? implode( ' • ', $parts ) : '—' );
			break;
		case 'inq_mail':
			echo esc_html( (string) get_post_meta( $post_id, '_hum_inq_mail_status', true ) );
			break;
	}
}
add_action( 'manage_hum_inquiry_posts_custom_column', 'hum_inquiry_admin_column_content', 10, 2 );

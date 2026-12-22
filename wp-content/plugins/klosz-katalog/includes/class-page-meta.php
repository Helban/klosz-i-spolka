<?php
/**
 * What search engines and messengers see: description, picture, canonical address, product data.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Prints meta tags, unless an SEO plugin already does.
 */
final class Page_Meta {

	private const DESCRIPTION_WORDS = 30;

	/**
	 * Hooks into the page head.
	 */
	public function register(): void {
		add_action( 'wp_head', $this->print_tags( ... ), 5 );
		// Where the owner writes the description of a page that does not open with a good one.
		add_action( 'init', static fn () => add_post_type_support( 'page', 'excerpt' ) );
	}

	/**
	 * Prints all tags of the current page.
	 */
	private function print_tags(): void {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || is_404() || is_search() ) {
			return;
		}

		$address     = $this->address();
		$description = $this->description();
		$picture     = $this->picture();

		if ( ! is_singular() && '' !== $address ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $address ) );
		}

		if ( '' !== $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}

		$tags = array(
			'og:type'         => is_singular( 'post' ) ? 'article' : 'website',
			'og:site_name'    => get_bloginfo( 'name' ),
			'og:locale'       => get_locale(),
			'og:title'        => wp_get_document_title(),
			'og:description'  => $description,
			'og:url'          => $address,
			'og:image'        => $picture[0] ?? '',
			'og:image:width'  => (string) ( $picture[1] ?? '' ),
			'og:image:height' => (string) ( $picture[2] ?? '' ),
		);

		foreach ( array_filter( $tags ) as $property => $content ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
		}

		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

		if ( is_singular( Lamps::POST_TYPE ) && ! post_password_required() ) {
			$this->print_product( $description, $picture[0] ?? '' );
		}
	}

	/**
	 * The page's own address without filters.
	 */
	private function address(): string {
		if ( is_singular() ) {
			return (string) wp_get_canonical_url();
		}

		$first_page = match ( true ) {
			is_post_type_archive() => get_post_type_archive_link( get_query_var( 'post_type' ) ),
			is_tax()               => get_term_link( get_queried_object() ),
			default                => '',
		};

		if ( ! is_string( $first_page ) || '' === $first_page ) {
			return '';
		}

		return is_paged() ? trailingslashit( $first_page ) . 'page/' . absint( get_query_var( 'paged' ) ) . '/' : $first_page;
	}

	/**
	 * One or two sentences about the page.
	 */
	private function description(): string {
		if ( is_front_page() ) {
			return get_bloginfo( 'description' );
		}

		if ( is_singular() && post_password_required() ) {
			return '';
		}

		if ( is_singular() ) {
			$page = get_queried_object();
			$text = '' === $page->post_excerpt ? $this->first_paragraph( $page->post_content ) : $page->post_excerpt;

			return wp_trim_words( $text, self::DESCRIPTION_WORDS );
		}

		if ( Catalogue_Headings::is_catalogue() ) {
			/* translators: 1: heading of the catalogue page, 2: site description. */
			$sentence = __( '%1$s with prices, sizes and colours of light. %2$s.', 'klosz-katalog' );

			return sprintf( $sentence, Catalogue_Headings::heading(), get_bloginfo( 'description' ) );
		}

		if ( is_post_type_archive( Projects::POST_TYPE ) ) {
			return __( 'Places we made lamps for, with the list of lamps used in each.', 'klosz-katalog' );
		}

		return '';
	}

	/**
	 * The text a page opens with, without headings and captions around it.
	 *
	 * @param string $content Post content.
	 */
	private function first_paragraph( string $content ): string {
		return preg_match( '~<p[^>]*>(.+?)</p>~s', $content, $paragraph ) ? $paragraph[1] : '';
	}

	/**
	 * Address, width and height of the picture to show with a link.
	 *
	 * @return array<int, mixed>
	 */
	private function picture(): array {
		$photo_id = is_singular() ? get_post_thumbnail_id() : 0;
		$photo    = wp_get_attachment_image_src( $photo_id ? $photo_id : (int) get_option( 'klosz_share_photo' ), 'large' );

		return is_array( $photo ) ? $photo : array();
	}

	/**
	 * Describes the lamp as a product.
	 *
	 * @param string $description Page description.
	 * @param string $picture     Address of the photo.
	 */
	private function print_product( string $description, string $picture ): void {
		$lamp    = new Lamp_Data( get_queried_object_id() );
		$product = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'name'        => html_entity_decode( get_the_title(), ENT_QUOTES | ENT_HTML5 ),
			'description' => $description,
			'image'       => $picture,
			'brand'       => array(
				'@type' => 'Brand',
				'name'  => get_bloginfo( 'name' ),
			),
		);

		if ( $lamp->price_amount() > 0 ) {
			$product['offers'] = array(
				'@type'         => 'AggregateOffer',
				'lowPrice'      => $lamp->price_amount(),
				'priceCurrency' => 'PLN',
				'availability'  => 'https://schema.org/MadeToOrder',
			);
		}

		wp_print_inline_script_tag(
			wp_json_encode( array_filter( $product ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			array( 'type' => 'application/ld+json' )
		);
	}
}

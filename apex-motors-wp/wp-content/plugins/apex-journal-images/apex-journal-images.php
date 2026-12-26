<?php
/**
 * Plugin Name: Apex Journal Images
 * Description: Hiển thị ảnh minh họa từ thư viện Apex Motors sau đoạn mở đầu của 20 bài Kiến thức xe.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

namespace ApexMotors\Journal;

defined( 'ABSPATH' ) || exit;

// Match the article slug and the media filename so a different installation
// cannot display an unrelated attachment just because its numeric ID matches.
const IMAGES = [
	'lamborghini-revuelto-' => [ 43, 'Lamborghini Revuelto', 'lamborghini-revuelto' ],
	'porsche-911-gt3-rs-' => [ 22, 'Porsche 911 GT3 RS', 'porsche-911-gt3-rs' ],
	'ferrari-296-gtb-' => [ 35, 'Ferrari 296 GTB', 'ferrari-296-gtb' ],
	'mclaren-750s-' => [ 51, 'McLaren 750S Coupe', 'mclaren-750s-coupe' ],
	'cach-chon-sieu-xe-' => [ 116, 'Aston Martin Valhalla', 'aston-martin-valhalla' ],
	'huong-dan-su-dung-showroom-' => [ 67, 'Ducati Panigale V4 S', 'ducati-panigale-v4-s' ],
	'so-sanh-sieu-xe-' => [ 148, 'Ferrari F80', 'ferrari-f80' ],
	'danh-sach-yeu-thich-' => [ 156, 'McLaren W1', 'mclaren-w1' ],
	'dat-lich-vip-' => [ 124, 'Aston Martin Vanquish', 'aston-martin-vanquish' ],
	'private-viewing-' => [ 140, 'Pagani Utopia', 'pagani-utopia' ],
	'msrp-va-deposit-' => [ 317, 'Maserati MC20', 'maserati-mc20' ],
	'doc-gia-xe-' => [ 318, 'Chevrolet Corvette ZR1', 'chevrolet-corvette-zr1' ],
	'doc-cong-suat-' => [ 324, 'Mercedes-AMG ONE', 'mercedes-amg-one' ],
	'doc-chi-so-tang-toc-' => [ 59, 'Rimac Nevera', 'rimac-nevera' ],
	'toc-do-toi-da-' => [ 92, 'Bugatti Chiron Super Sport', 'bugatti-chiron-super-sport' ],
	'chon-cau-hinh-' => [ 84, 'Bugatti Tourbillon', 'bugatti-tourbillon' ],
	'checklist-xem-cabin-' => [ 313, 'Gordon Murray T.50', 'gordon-murray-t-50' ],
	'chuan-bi-cau-hoi-bao-duong-' => [ 108, 'Aston Martin Valkyrie', 'aston-martin-valkyrie' ],
	'anh-xe-va-thong-so-' => [ 100, 'Apollo Intensa Emozione', 'apollo-intensa-emozione' ],
	'chuan-bi-buoi-tu-van-' => [ 332, 'Lotus Evija', 'lotus-evija' ],
];

function illustrate_article( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || is_feed() ) {
		return $content;
	}

	$end = stripos( $content, '</p>' );
	if ( false === $end || false !== stripos( $content, '<img' ) || has_post_thumbnail() ) {
		return $content;
	}

	$slug = get_post_field( 'post_name', get_the_ID() );
	foreach ( IMAGES as $prefix => [ $id, $model, $filename ] ) {
		if ( 0 !== strpos( $slug, $prefix ) ) {
			continue;
		}
		$file = get_attached_file( $id );
		if ( ! $file || 0 !== strpos( wp_basename( $file ), $filename ) || ! wp_attachment_is_image( $id ) ) {
			return $content;
		}

		$image = wp_get_attachment_image(
			$id,
			'large',
			false,
			[
				'alt'   => 'Ảnh minh họa xe ' . $model,
				'sizes' => '(max-width: 960px) 92vw, 880px',
				'style' => 'display:block;width:100%;height:auto;border-radius:8px',
			]
		);
		if ( ! $image ) {
			return $content;
		}

		$figure = sprintf(
			'<figure class="apex-journal-image" style="max-width:880px;margin:1.75rem auto"><a href="%s">%s</a><figcaption style="margin-top:.65rem;text-align:center;font-size:.9rem;line-height:1.5">%s · Ảnh minh họa từ thư viện Apex Motors</figcaption></figure>',
			esc_url( wp_get_attachment_url( $id ) ),
			$image,
			esc_html( $model )
		);
		return substr_replace( $content, $figure, $end + 4, 0 );
	}
	return $content;
}

add_filter( 'the_content', __NAMESPACE__ . '\\illustrate_article', 15 );

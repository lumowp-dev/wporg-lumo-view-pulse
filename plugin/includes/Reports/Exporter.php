<?php
/**
 * CSV / XML export.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Reports;

defined( 'ABSPATH' ) || exit;

/**
 * Download helpers. No IPs or hashes.
 */
class Exporter {

	/**
	 * Stream a file and exit.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, array<string, mixed>> $rows   Rows.
	 * @param string                           $format csv|xml.
	 */
	public static function send( array $rows, string $format ): void {
		$format = 'xml' === $format ? 'xml' : 'csv';
		$stamp  = gmdate( 'Ymd-His' );
		if ( 'csv' === $format ) {
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="lvp-views-' . $stamp . '.csv"' );
			$header = self::csv_line( array( 'id', 'title', 'views' ) );
			echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV encoding in csv_line().
			foreach ( $rows as $row ) {
				$id   = (int) $row['object_id'];
				$line = self::csv_line(
					array(
						(string) $id,
						get_the_title( $id ),
						(string) (int) $row['hits'],
					)
				);
				echo $line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV encoding in csv_line().
			}
			exit;
		}

		header( 'Content-Type: application/xml; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="lvp-views-' . $stamp . '.xml"' );
		echo '<?xml version="1.0" encoding="UTF-8"?><items>';
		foreach ( $rows as $row ) {
			$id = (int) $row['object_id'];
			echo '<item><id>' . esc_html( (string) $id ) . '</id><title>' . esc_html( get_the_title( $id ) ) . '</title><views>' . esc_html( (string) (int) $row['hits'] ) . '</views></item>';
		}
		echo '</items>';
		exit;
	}

	/**
	 * One RFC-style CSV line.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string> $fields Fields.
	 * @return string
	 */
	private static function csv_line( array $fields ): string {
		$out = array();
		foreach ( $fields as $field ) {
			$field = (string) $field;
			if ( false !== strpbrk( $field, ",\"\n\r" ) ) {
				$field = '"' . str_replace( '"', '""', $field ) . '"';
			}
			$out[] = $field;
		}
		return implode( ',', $out ) . "\r\n";
	}
}

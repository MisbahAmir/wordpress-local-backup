<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CEB_Question_Splitter
 */
class CEB_Question_Splitter {

	/**
	 * Split questions evenly across a category level
	 *
	 * @param array  $questions Normalized questions.
	 * @param string $group_by  top | middle | bottom.
	 * @param int    $total     Total questions requested.
	 * @return array
	 */
	public static function split_evenly( array $questions, string $group_by, int $total ) {

		if ( empty( $questions ) || $total <= 0 ) {
			return array();
		}

		// Group questions by selected category level
		$groups = array();

		foreach ( $questions as $q ) {
			if ( empty( $q[ $group_by ] ) ) {
				continue;
			}
			$groups[ $q[ $group_by ] ][] = $q;
		}

		if ( empty( $groups ) ) {
			return array();
		}

		// Sort each group by upload date (ASC)
		foreach ( $groups as &$items ) {
			usort( $items, fn( $a, $b ) => $a['created'] <=> $b['created'] );
		}

		$group_count = count( $groups );
		$per_group   = floor( $total / $group_count );
		$remainder   = $total % $group_count;

		$final = array();

		foreach ( $groups as $items ) {
			$take  = $per_group + ( $remainder-- > 0 ? 1 : 0 );
			$final = array_merge( $final, array_slice( $items, 0, $take ) );
		}

		return array_slice( $final, 0, $total );
	}
}

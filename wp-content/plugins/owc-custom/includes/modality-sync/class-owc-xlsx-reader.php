<?php
defined( 'ABSPATH' ) || exit;

/**
 * Minimal .xlsx reader.
 *
 * An .xlsx file is a zip of XML parts. This reads just what the provider
 * locator workbook needs: the sheet-name -> part map, shared strings, and
 * per-sheet rows keyed by their header row text (not fixed column letters,
 * since the different tabs don't all have the same columns).
 *
 * Deliberately hand-written rather than a vendored third-party library —
 * no external dependency, and the format used here was verified against
 * the real workbook before writing this.
 */
class OWC_Xlsx_Reader {

	const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
	const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

	/** @var ZipArchive */
	private $zip;

	/** @var array sheet name => part path (e.g. "xl/worksheets/sheet1.xml") */
	private $sheet_parts = array();

	/** @var string[] shared string table, indexed by position */
	private $shared_strings = array();

	public function __construct( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'PHP zip extension is required to read .xlsx files.' );
		}

		$this->zip = new ZipArchive();
		if ( true !== $this->zip->open( $path ) ) {
			throw new RuntimeException( "Could not open '{$path}' as a zip/xlsx file." );
		}

		$this->load_sheet_map();
		$this->load_shared_strings();
	}

	/**
	 * @return string[] sheet names, in workbook order.
	 */
	public function sheet_names() {
		return array_keys( $this->sheet_parts );
	}

	/**
	 * Read one sheet's data rows, keyed by trimmed header-row text.
	 *
	 * @param string $sheet_name
	 * @return array[] list of associative rows; blank rows are skipped.
	 */
	public function rows( $sheet_name ) {
		if ( ! isset( $this->sheet_parts[ $sheet_name ] ) ) {
			throw new RuntimeException( "Unknown sheet '{$sheet_name}'." );
		}

		$dom = $this->load_xml( $this->sheet_parts[ $sheet_name ] );
		$xp  = $this->xpath( $dom );

		$row_nodes = $xp->query( '//m:sheetData/m:row' );
		if ( 0 === $row_nodes->length ) {
			return array();
		}

		// Header row: column number => trimmed header text.
		$headers = array();
		foreach ( $this->cells_of_row( $row_nodes->item( 0 ), $xp ) as $col => $val ) {
			$val = trim( (string) $val );
			if ( '' !== $val ) {
				$headers[ $col ] = $val;
			}
		}

		$rows = array();
		for ( $i = 1; $i < $row_nodes->length; $i++ ) {
			$cells = $this->cells_of_row( $row_nodes->item( $i ), $xp );
			if ( empty( $cells ) ) {
				continue;
			}
			$row = array();
			foreach ( $headers as $col => $name ) {
				$row[ $name ] = isset( $cells[ $col ] ) ? trim( (string) $cells[ $col ] ) : '';
			}
			// Skip rows that are entirely blank under the known headers.
			if ( 0 === count( array_filter( $row, static fn( $v ) => '' !== $v ) ) ) {
				continue;
			}
			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * @return array column-number => cell value, for one <row>.
	 */
	private function cells_of_row( DOMElement $row_node, DOMXPath $xp ) {
		$out = array();
		foreach ( $xp->query( 'm:c', $row_node ) as $c ) {
			$ref = $c->getAttribute( 'r' );
			if ( ! preg_match( '/^([A-Z]+)/', $ref, $m ) ) {
				continue;
			}
			$col = $this->col_to_num( $m[1] );
			$type = $c->getAttribute( 't' );

			$val = '';
			if ( 's' === $type ) {
				$v = $xp->query( 'm:v', $c )->item( 0 );
				if ( $v ) {
					$idx = (int) $v->textContent;
					$val = isset( $this->shared_strings[ $idx ] ) ? $this->shared_strings[ $idx ] : '';
				}
			} elseif ( 'inlineStr' === $type ) {
				$is = $xp->query( 'm:is', $c )->item( 0 );
				$val = $is ? $this->all_text( $is ) : '';
			} else {
				$v = $xp->query( 'm:v', $c )->item( 0 );
				$val = $v ? $v->textContent : '';
			}

			if ( '' !== trim( (string) $val ) ) {
				$out[ $col ] = $val;
			}
		}
		return $out;
	}

	private function all_text( DOMElement $node ) {
		$text = '';
		foreach ( $node->getElementsByTagNameNS( self::NS, 't' ) as $t ) {
			$text .= $t->textContent;
		}
		return $text;
	}

	private function load_sheet_map() {
		$wb_dom  = $this->load_xml( 'xl/workbook.xml' );
		$wb_xp   = $this->xpath( $wb_dom );
		$rel_dom = $this->load_xml( 'xl/_rels/workbook.xml.rels' );

		// rId => target path, from the rels part (its own default namespace).
		$rel_map = array();
		foreach ( $rel_dom->getElementsByTagName( 'Relationship' ) as $rel ) {
			$rel_map[ $rel->getAttribute( 'Id' ) ] = 'xl/' . ltrim( $rel->getAttribute( 'Target' ), '/' );
		}

		foreach ( $wb_xp->query( '//m:sheets/m:sheet' ) as $sheet ) {
			$name = $sheet->getAttribute( 'name' );
			$rid  = $sheet->getAttributeNS( self::REL_NS, 'id' );
			if ( $name && isset( $rel_map[ $rid ] ) ) {
				$this->sheet_parts[ $name ] = $rel_map[ $rid ];
			}
		}
	}

	private function load_shared_strings() {
		if ( false === $this->zip->locateName( 'xl/sharedStrings.xml' ) ) {
			return; // Workbook has no shared strings (all inline) — fine.
		}
		$dom = $this->load_xml( 'xl/sharedStrings.xml' );
		foreach ( $dom->getElementsByTagNameNS( self::NS, 'si' ) as $si ) {
			$this->shared_strings[] = $this->all_text( $si );
		}
	}

	private function load_xml( $part ) {
		$xml = $this->zip->getFromName( $part );
		if ( false === $xml ) {
			throw new RuntimeException( "Missing part '{$part}' in xlsx." );
		}
		$dom = new DOMDocument();
		$dom->loadXML( $xml );
		return $dom;
	}

	private function xpath( DOMDocument $dom ) {
		$xp = new DOMXPath( $dom );
		$xp->registerNamespace( 'm', self::NS );
		return $xp;
	}

	private function col_to_num( $letters ) {
		$n = 0;
		foreach ( str_split( $letters ) as $ch ) {
			$n = $n * 26 + ( ord( $ch ) - 64 );
		}
		return $n;
	}
}

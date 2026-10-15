<?php
defined( 'ABSPATH' ) || exit;

/**
 * Provider-locator -> location-services sync configuration.
 *
 * Secrets (the Dropbox link, the Anthropic key) are NOT here — they're read
 * from wp-config.php constants so this file can be committed. See
 * README.md in this directory for the constants to define.
 *
 * Everything else here is curated policy, agreed with the site owner:
 *   - which free-text "Clinics" tokens mean which real clinic
 *   - which sheet tab maps to which clinical service
 *   - which additional services get derived from free-text via the LLM step
 *   - which services the sync is allowed to touch at all
 */
function owc_modality_sync_config() {
	$config = array(

		// Where to fetch the workbook from (a Dropbox "…&dl=1" direct-download
		// link), and the model to use for the free-text classification step.
		'sheet_url'      => defined( 'OWC_MODALITY_SHEET_URL' ) ? OWC_MODALITY_SHEET_URL : '',
		'anthropic_key'  => defined( 'OWC_ANTHROPIC_API_KEY' ) ? OWC_ANTHROPIC_API_KEY : '',
		'anthropic_model' => defined( 'OWC_ANTHROPIC_MODEL' ) ? OWC_ANTHROPIC_MODEL : 'claude-haiku-4-5-20251001',

		// The 8 provider-locator tabs to read. "Past" is deliberately excluded
		// — anyone only listed there is, by construction, not currently
		// backing any service anywhere (which is what makes removal-flagging
		// work: a service is flagged when nobody *current* backs it).
		'tabs'           => array( 'CHIRO', 'RMT-OSTEO', 'PHYSIO', 'ACUP', 'NATUROPATH', 'Orthotics', 'PSYCH', 'KIN' ),

		// Sheet tab -> the one service every provider on that tab backs,
		// deterministically, at every clinic they're matched to.
		// name => [ display name, /services/ slug ]
		'tab_services'   => array(
			'CHIRO'      => array( 'Chiropractic', 'chiropractic' ),
			'RMT-OSTEO'  => array( 'Massage Therapy', 'massage-therapy' ),
			'PHYSIO'     => array( 'Physiotherapy', 'physiotherapy' ),
			'ACUP'       => array( 'Acupuncture', 'acupuncture' ),
			'NATUROPATH' => array( 'Naturopathic Medicine', 'naturopathic-medicine' ),
			'Orthotics'  => array( 'Custom Orthotics', 'custom-orthotics' ),
			'PSYCH'      => array( 'Psychological Support', 'psychological-support' ),
			'KIN'        => array( 'Kinesiology', 'kinesiology-calgary' ),
		),

		// Additional services that only show up in the free-text "Areas of
		// Interest" / "Modalities" columns, so need the LLM classification
		// step. slug === null means "list it, but there's no /services/ page
		// to link to" (currently just Osteopathy).
		'llm_services'   => array(
			'Traditional Chinese Medicine' => 'traditional-chinese-medicine',
			'Osteopathy'                   => null,
			'Active Release Technique'     => 'active-release-technique',
			'Graston Therapy'              => 'graston-therapy',
			'Assisted Stretch Therapy'     => 'stretch-therapy-calgary',
			'Laser Therapy'                => 'laser-therapy',
			'Shockwave Therapy'            => 'shockwave-therapy',
		),

		// Some free-text services should only ever be derived for providers on
		// certain base-discipline tabs — e.g. a chiropractor's note mentioning
		// "acupuncture" almost always means chiropractic/dry-needling
		// acupuncture, not a Traditional Chinese Medicine practice. A service
		// with no entry here is eligible from any tab.
		'llm_service_tabs' => array(
			'Traditional Chinese Medicine' => array( 'ACUP', 'NATUROPATH' ),
		),

		// Known alternate spellings for names that already exist on location
		// pages, so the diff recognises them as the same service instead of
		// proposing a duplicate. (Comparison is otherwise case/space-insensitive.)
		'name_aliases'   => array(
			'psychology'       => 'Psychological Support',
			'stretch therapy'  => 'Assisted Stretch Therapy',
		),

		// Free-text "Clinics" cell -> real clinic. Matched as whole-word /
		// whole-phrase substrings against the lower-cased cell text (see
		// OWC_Modality_Parser::match_clinics()), so a cell can contain junk
		// around a real name ("OABNR ends Sept 20/23 / Strathmore starts…"
		// still matches "strathmore") without false-splitting on stray
		// punctuation.
		'clinic_aliases' => array(
			'airdrie active' => 'airdrie',
			'airdrie'        => 'airdrie',
			'airdire'        => 'airdrie', // typo seen in the sheet
			'trans canada'   => 'trans-canada',
			'transcanada'    => 'trans-canada',
			'tc'             => 'trans-canada',
			'bow bottom'     => 'bow-bottom',
			'bowness'        => 'bowness',
			'brentwood'      => 'brentwood',
			'canyon meadows' => 'canyon-meadows',
			'canyon'         => 'canyon-meadows',
			'crowfoot'       => 'crowfoot',
			'glamorgan'      => 'glamorgan',
			'high river'     => 'high-river',
			'marlborough'    => 'marlborough',
			'renfrew'        => 'renfrew',
			'shawnessy'      => 'shawnessy',
			'strathmore'     => 'strathmore',
			'sunridge'       => 'sunridge',
			'victoria park'  => 'victoria-park-chiropractor',
		),

		// Recognised-but-intentionally-ignored tokens: matched the same way
		// as clinic_aliases, but rows that hit only these are silently
		// skipped instead of landing in the "unresolved" report. (CPS Onsite
		// only ever shows practitioner names on the public site, never a
		// services list, so there's nothing to sync there.)
		'clinic_skip'    => array( 'cps' ),

		// Special token meaning "every mapped clinic" (e.g. the pedorthist
		// on the Orthotics tab).
		'all_locations_token' => 'all locations',
	);

	return apply_filters( 'owc_modality_sync_config', $config );
}

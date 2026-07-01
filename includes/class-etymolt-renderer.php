<?php
/**
 * Verdict card renderer. Single source of truth for HTML across shortcode,
 * Gutenberg block server render, and admin tool.
 *
 * @package Etymolt_Brand_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Etymolt_Renderer
 */
class Etymolt_Renderer {

	/**
	 * The disclaimer string must appear verbatim on every verdict card.
	 */
	const DISCLAIMER = 'Clearance signal, not legal advice. Consult a trademark attorney before adopting a name in commerce.';

	/**
	 * Render a full verdict card from a decoded API response.
	 *
	 * @param array $data Decoded API JSON body.
	 * @return string Escaped HTML.
	 */
	public static function render_verdict( array $data ) {
		$verdict         = self::normalize_verdict( isset( $data['verdict'] ) ? $data['verdict'] : '' );
		$score           = self::normalize_score( isset( $data['score'] ) ? $data['score'] : null );
		$score_explainer = isset( $data['score_explainer'] ) ? (string) $data['score_explainer'] : '';
		if ( '' === $score_explainer && isset( $data['explainer'] ) ) {
			$score_explainer = (string) $data['explainer'];
		}
		$name            = isset( $data['name'] ) ? (string) $data['name'] : '';
		$findings        = isset( $data['findings'] ) && is_array( $data['findings'] ) ? $data['findings'] : array();
		$signature_kid   = isset( $data['signature_key_id'] ) ? (string) $data['signature_key_id'] : '';
		if ( '' === $signature_kid && isset( $data['signature'] ) && is_array( $data['signature'] ) && isset( $data['signature']['key_id'] ) ) {
			$signature_kid = (string) $data['signature']['key_id'];
		}
		$verdict_id      = isset( $data['verdict_id'] ) ? (string) $data['verdict_id'] : '';

		$verdict_class = self::verdict_css_class( $verdict );
		$verdict_label = self::verdict_display_label( $verdict );

		// Top 3 findings.
		$top_findings = array_slice( $findings, 0, 3 );

		// Verify URL (permalink for the signed verdict).
		$verify_href = ETYMOLT_BC_VERIFY_URL;
		if ( '' !== $verdict_id ) {
			$verify_href .= '#' . rawurlencode( $verdict_id );
		}

		ob_start();
		?>
<div class="etymolt-bc-card etymolt-bc-verdict-<?php echo esc_attr( $verdict_class ); ?>" role="region" aria-label="<?php echo esc_attr__( 'Etymolt brand check verdict', 'etymolt-brand-check' ); ?>">
	<div class="etymolt-bc-card__header">
		<span class="etymolt-bc-card__badge etymolt-bc-badge-<?php echo esc_attr( $verdict_class ); ?>">
			<?php echo esc_html( $verdict_label ); ?>
		</span>
		<?php if ( '' !== $name ) : ?>
			<span class="etymolt-bc-card__name"><?php echo esc_html( $name ); ?></span>
		<?php endif; ?>
	</div>

	<div class="etymolt-bc-card__score">
		<div class="etymolt-bc-card__score-row">
			<span class="etymolt-bc-card__score-label"><?php echo esc_html__( 'Score', 'etymolt-brand-check' ); ?></span>
			<span class="etymolt-bc-card__score-value"><?php echo esc_html( (string) $score ); ?><span class="etymolt-bc-card__score-max">/100</span></span>
		</div>
		<div class="etymolt-bc-card__score-bar" role="progressbar"
			aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $score ); ?>">
			<div class="etymolt-bc-card__score-fill etymolt-bc-fill-<?php echo esc_attr( $verdict_class ); ?>"
				style="width: <?php echo esc_attr( (string) $score ); ?>%;"></div>
		</div>
		<?php if ( '' !== $score_explainer ) : ?>
			<p class="etymolt-bc-card__score-explainer"><?php echo esc_html( $score_explainer ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $top_findings ) ) : ?>
		<div class="etymolt-bc-card__findings">
			<h4 class="etymolt-bc-card__findings-title"><?php echo esc_html__( 'Top findings', 'etymolt-brand-check' ); ?></h4>
			<ul class="etymolt-bc-card__findings-list">
				<?php foreach ( $top_findings as $finding ) : ?>
					<?php
					$finding_text = self::finding_to_text( $finding );
					if ( '' === $finding_text ) {
						continue;
					}
					?>
					<li class="etymolt-bc-card__finding"><?php echo esc_html( $finding_text ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="etymolt-bc-card__signature">
		<?php if ( '' !== $signature_kid ) : ?>
			<span class="etymolt-bc-card__sig-label"><?php echo esc_html__( 'Signed', 'etymolt-brand-check' ); ?></span>
			<code class="etymolt-bc-card__sig-kid"><?php echo esc_html( $signature_kid ); ?></code>
		<?php endif; ?>
		<a class="etymolt-bc-card__sig-verify" href="<?php echo esc_url( $verify_href ); ?>" target="_blank" rel="noopener noreferrer">
			<?php echo esc_html__( 'Verify this verdict', 'etymolt-brand-check' ); ?>
		</a>
	</div>

	<p class="etymolt-bc-card__disclaimer">
		<?php echo esc_html( self::DISCLAIMER ); ?>
	</p>
</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render an error card (missing config, transport failure, etc.).
	 *
	 * @param string $message Error message.
	 * @return string Escaped HTML.
	 */
	public static function render_error( $message ) {
		$message = (string) $message;
		ob_start();
		?>
<div class="etymolt-bc-card etymolt-bc-card--error" role="alert">
	<div class="etymolt-bc-card__header">
		<span class="etymolt-bc-card__badge etymolt-bc-badge-error">
			<?php echo esc_html__( 'Etymolt Brand Check', 'etymolt-brand-check' ); ?>
		</span>
	</div>
	<p class="etymolt-bc-card__error-message"><?php echo esc_html( $message ); ?></p>
	<p class="etymolt-bc-card__disclaimer"><?php echo esc_html( self::DISCLAIMER ); ?></p>
</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Normalize the verdict enum to one of PROCEED / PROCEED_STRATEGIC / ABANDON.
	 *
	 * @param mixed $raw Raw value.
	 * @return string
	 */
	protected static function normalize_verdict( $raw ) {
		$v = strtoupper( trim( (string) $raw ) );
		if ( in_array( $v, array( 'PROCEED', 'PROCEED_STRATEGIC', 'ABANDON' ), true ) ) {
			return $v;
		}
		return '';
	}

	/**
	 * Normalize the score to an int in [0, 100].
	 *
	 * @param mixed $raw Raw value.
	 * @return int
	 */
	protected static function normalize_score( $raw ) {
		if ( is_numeric( $raw ) ) {
			$n = (int) round( (float) $raw );
			if ( $n < 0 ) {
				return 0;
			}
			if ( $n > 100 ) {
				return 100;
			}
			return $n;
		}
		return 0;
	}

	/**
	 * Map a verdict enum to a CSS class suffix (proceed, strategic, abandon, unknown).
	 *
	 * @param string $verdict Normalized verdict.
	 * @return string
	 */
	protected static function verdict_css_class( $verdict ) {
		switch ( $verdict ) {
			case 'PROCEED':
				return 'proceed';
			case 'PROCEED_STRATEGIC':
				return 'strategic';
			case 'ABANDON':
				return 'abandon';
			default:
				return 'unknown';
		}
	}

	/**
	 * Display label for the badge.
	 *
	 * @param string $verdict Normalized verdict.
	 * @return string
	 */
	protected static function verdict_display_label( $verdict ) {
		switch ( $verdict ) {
			case 'PROCEED':
				return __( 'Proceed', 'etymolt-brand-check' );
			case 'PROCEED_STRATEGIC':
				return __( 'Proceed (strategic)', 'etymolt-brand-check' );
			case 'ABANDON':
				return __( 'Abandon', 'etymolt-brand-check' );
			default:
				return __( 'Unknown', 'etymolt-brand-check' );
		}
	}

	/**
	 * Coerce a finding item (string or object with common fields) into plain text.
	 *
	 * @param mixed $finding Finding entry from the API response.
	 * @return string
	 */
	protected static function finding_to_text( $finding ) {
		if ( is_string( $finding ) ) {
			return trim( $finding );
		}
		if ( is_array( $finding ) ) {
			foreach ( array( 'message', 'text', 'label', 'summary', 'description' ) as $key ) {
				if ( isset( $finding[ $key ] ) && is_string( $finding[ $key ] ) && '' !== trim( $finding[ $key ] ) ) {
					return trim( $finding[ $key ] );
				}
			}
			// Fallback: type + severity if present.
			$parts = array();
			if ( isset( $finding['type'] ) && is_string( $finding['type'] ) ) {
				$parts[] = $finding['type'];
			}
			if ( isset( $finding['severity'] ) && is_string( $finding['severity'] ) ) {
				$parts[] = '(' . $finding['severity'] . ')';
			}
			if ( ! empty( $parts ) ) {
				return implode( ' ', $parts );
			}
		}
		return '';
	}
}

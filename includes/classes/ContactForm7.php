<?php
/**
 * Automatic Contact Form 7 protection and an inline form-tag.
 *
 * @package Eighteen73\Challenge
 */

namespace Eighteen73\Challenge;

defined( 'ABSPATH' ) || exit;

/** Protect Contact Form 7 submissions and register a [challenge] form-tag. */
class ContactForm7 {
	use Singleton;

	/** Form-tag type editors place for inline positioning. */
	public const TAG = 'challenge';

	/** Validation field name; CF7 shows errors in the wrapper with this data-name. */
	public const FIELD = 'form-challenge';

	/**
	 * Whether hooks have been registered.
	 *
	 * @var bool
	 */
	private bool $registered = false;

	/** Register hooks after Contact Form 7 has loaded. */
	public function setup(): void {
		if ( $this->registered || ! class_exists( 'WPCF7_ContactForm' ) ) {
			return;
		}
		$this->registered = true;
		add_action( 'wpcf7_init', [ $this, 'register_tag' ] );
		if ( did_action( 'wpcf7_init' ) ) {
			$this->register_tag();
		}
		add_filter( 'wpcf7_form_elements', [ $this, 'form_elements' ] );
		// Run after field validation so invalid submissions do not spend a single-use token.
		add_filter( 'wpcf7_validate', [ $this, 'validate' ], 20 );
		add_filter( 'wpcf7_posted_data', [ $this, 'posted_data' ] );
	}

	/** Register the [challenge] form-tag outside CF7's automatic paragraphs. */
	public function register_tag(): void {
		wpcf7_add_form_tag( self::TAG, [ $this, 'tag' ], [ 'display-block' => true ] );
	}

	/**
	 * Check whether editors placed a [challenge] form-tag.
	 *
	 * @param \WPCF7_ContactForm $form Contact form.
	 * @return bool Whether an inline tag exists.
	 */
	private function has_tag( \WPCF7_ContactForm $form ): bool {
		return [] !== $form->scan_form_tags( [ 'type' => self::TAG ] );
	}

	/**
	 * Check the global default and any explicit form-tag.
	 *
	 * @param \WPCF7_ContactForm $form Contact form.
	 * @return bool Whether the form requires verification.
	 */
	private function protected( \WPCF7_ContactForm $form ): bool {
		return ! empty( Settings::options()['cf7_all'] ) || $this->has_tag( $form );
	}

	/**
	 * Return the widget inside the wrapper CF7 uses to display field errors.
	 *
	 * @param \WPCF7_ContactForm $form   Contact form.
	 * @param bool               $inline Explicit widget placement.
	 * @return string Escaped markup.
	 */
	private function widget( \WPCF7_ContactForm $form, bool $inline = false ): string {
		return sprintf(
			'<div class="wpcf7-form-control-wrap form-challenge-wrap" data-name="%s">%s</div>',
			esc_attr( self::FIELD ),
			Challenge::instance()->driver()->render( 'cf7_' . (int) $form->id(), $inline )
		);
	}

	/**
	 * Render the [challenge] form-tag in its chosen position.
	 *
	 * @return string Widget markup.
	 */
	public function tag(): string {
		$form = \WPCF7_ContactForm::get_current();
		if ( ! $form instanceof \WPCF7_ContactForm || ! Challenge::instance()->active() ) {
			return '';
		}
		return $this->widget( $form, true );
	}

	/**
	 * Enqueue assets and add an automatic widget when no form-tag was placed.
	 *
	 * @param string $html Rendered form fields.
	 * @return string Updated markup.
	 */
	public function form_elements( string $html ): string {
		$form = \WPCF7_ContactForm::get_current();
		if ( ! $form instanceof \WPCF7_ContactForm || ! Challenge::instance()->active() || ! $this->protected( $form ) ) {
			return $html;
		}
		Challenge::instance()->enqueue();
		if ( $this->has_tag( $form ) ) {
			return $html;
		}
		$widget = $this->widget( $form );
		if ( ! preg_match( '~<(?:input|button)\b[^>]*\stype\s*=\s*([\'"]?)submit\1[^>]*>~i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
			return $html . $widget;
		}
		$offset = $match[0][1];
		// CF7 wraps inline submit tags in paragraphs; a block widget inside <p> would split it.
		if ( preg_match_all( '~<p\b[^>]*>~i', substr( $html, 0, $offset ), $paragraphs, PREG_OFFSET_CAPTURE ) ) {
			$paragraph = end( $paragraphs[0] )[1];
			if ( false === stripos( substr( $html, $paragraph, $offset - $paragraph ), '</p>' ) ) {
				$offset = $paragraph;
			}
		}
		return substr_replace( $html, $widget, $offset, 0 );
	}

	/**
	 * Verify otherwise-valid submissions and show failures beside the widget.
	 *
	 * @param \WPCF7_Validation $result CF7 validation result.
	 * @return \WPCF7_Validation Updated result.
	 */
	public function validate( $result ) {
		$submission = \WPCF7_Submission::get_instance();
		$form       = $submission ? $submission->get_contact_form() : null;
		if ( ! $result->is_valid() || ! $form instanceof \WPCF7_ContactForm || ! Challenge::instance()->active() || ! $this->protected( $form ) ) {
			return $result;
		}
		if ( ! Challenge::instance()->verify( 'cf7_' . (int) $form->id() ) ) {
			$result->invalidate(
				[
					'type' => self::TAG,
					'name' => self::FIELD,
				],
				__( 'Verification failed. Please complete verification and try again.', 'challenge' )
			);
		}
		return $result;
	}

	/**
	 * Keep provider tokens out of mail-tags and stored submissions, such as Flamingo.
	 *
	 * @param array $data Posted data.
	 * @return array Posted data without the token.
	 */
	public function posted_data( $data ) {
		if ( is_array( $data ) ) {
			unset( $data['form_challenge_token'] );
		}
		return $data;
	}
}

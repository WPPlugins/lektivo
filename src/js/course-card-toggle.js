/**
 * Course card "Show more / Show less" excerpt toggle.
 *
 * Syncs aria-expanded with the controlled description's is-open class.
 * Markup ships aria-controls and aria-expanded="false"; this script owns
 * click handling (no inline onclick).
 */
( function () {
	'use strict';

	const TOGGLE_SELECTOR = '.lektivo-course-card__toggle';

	/**
	 * Apply open/closed state to the toggle and its controlled region.
	 *
	 * @param {HTMLElement} button Toggle button.
	 * @param {boolean}     open   Whether the excerpt should be expanded.
	 */
	function setExpanded( button, open ) {
		const targetId = button.getAttribute( 'aria-controls' );
		const target = targetId ? document.getElementById( targetId ) : null;
		if ( ! target ) {
			return;
		}

		target.classList.toggle( 'is-open', open );
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );

		const showLabel =
			button.getAttribute( 'data-lektivo-show-label' ) || '';
		const hideLabel =
			button.getAttribute( 'data-lektivo-hide-label' ) || '';
		button.textContent = open ? hideLabel : showLabel;
	}

	/**
	 * Handle clicks on course-card excerpt toggles.
	 *
	 * @param {MouseEvent} event Click event.
	 */
	function onClick( event ) {
		const button = event.target.closest( TOGGLE_SELECTOR );
		if ( ! button || button.tagName !== 'BUTTON' ) {
			return;
		}

		const expanded = button.getAttribute( 'aria-expanded' ) === 'true';
		setExpanded( button, ! expanded );
	}

	document.addEventListener( 'click', onClick );
} )();

/**
 * Shared admin helpers for Lektivo repeatable meta-box rows.
 *
 * Expects window.lektivoAdminMeta from wp_localize_script.
 */
( function () {
	'use strict';

	function removeLabel() {
		return (
			( window.lektivoAdminMeta &&
				window.lektivoAdminMeta.removeLabel ) ||
			'Remove'
		);
	}

	function labelPlaceholder() {
		return (
			( window.lektivoAdminMeta && window.lektivoAdminMeta.labelLabel ) ||
			'Label'
		);
	}

	function pricePlaceholder() {
		return (
			( window.lektivoAdminMeta && window.lektivoAdminMeta.priceLabel ) ||
			'Price'
		);
	}

	function specialtyLabel() {
		return (
			( window.lektivoAdminMeta &&
				window.lektivoAdminMeta.specialtyLabel ) ||
			'Specialty'
		);
	}

	function roomLabel() {
		return (
			( window.lektivoAdminMeta && window.lektivoAdminMeta.roomLabel ) ||
			'Room'
		);
	}

	/**
	 * Escape a value for use inside a double-quoted HTML attribute.
	 *
	 * @param {string} value Raw attribute value.
	 * @return {string} Escaped value.
	 */
	function escapeAttr( value ) {
		return String( value )
			.replace( /&/g, '&amp;' )
			.replace( /"/g, '&quot;' )
			.replace( /</g, '&lt;' );
	}

	/**
	 * Next unique pricing-tier index for POST field names.
	 *
	 * Uses a monotonically increasing counter on the container so remove+add
	 * never reuses an index still present on remaining rows (PHP would keep
	 * only the last duplicate key and drop a tier on save).
	 *
	 * @param {HTMLElement} container Pricing tiers container.
	 * @return {number} Index for the new row.
	 */
	function pricingFieldPrefix( container ) {
		const prefix = container.dataset.fieldPrefix;
		return prefix || '_lektivo_course_pricing';
	}

	function nextPricingIndex( container ) {
		const fromDataset = container.dataset.nextIndex;
		if ( undefined !== fromDataset && '' !== fromDataset ) {
			const parsed = parseInt( fromDataset, 10 );
			const index = Number.isNaN( parsed ) ? 0 : parsed;
			container.dataset.nextIndex = String( index + 1 );
			return index;
		}

		const fieldPrefix = pricingFieldPrefix( container );

		const max = Array.prototype.reduce.call(
			container.querySelectorAll( 'input[name^="' + fieldPrefix + '["]' ),
			function ( acc, input ) {
				const match = input.name.match(
					new RegExp(
						'^' +
							fieldPrefix.replace(
								/[.*+?^${}()|[\]\\]/g,
								'\\$&'
							) +
							'\\[(\\d+)\\]'
					)
				);
				if ( ! match ) {
					return acc;
				}
				return Math.max( acc, parseInt( match[ 1 ], 10 ) );
			},
			-1
		);
		const index = max + 1;
		container.dataset.nextIndex = String( index + 1 );
		return index;
	}

	/**
	 * Appends a pricing tier row to #lektivo-pricing-tiers.
	 */
	window.lektivoAddTierRow = function () {
		const container = document.getElementById( 'lektivo-pricing-tiers' );
		if ( ! container ) {
			return;
		}
		const index = nextPricingIndex( container );
		const fieldPrefix = pricingFieldPrefix( container );
		const row = document.createElement( 'div' );
		row.className = 'lektivo-row';
		const labelText = escapeAttr( labelPlaceholder() );
		const priceText = escapeAttr( pricePlaceholder() );
		row.innerHTML =
			'<input type="text"' +
			' name="' +
			fieldPrefix +
			'[' +
			index +
			'][label]"' +
			' placeholder="' +
			labelText +
			'"' +
			' aria-label="' +
			labelText +
			'"' +
			' class="regular-text">' +
			' <input type="text"' +
			' name="' +
			fieldPrefix +
			'[' +
			index +
			'][price]"' +
			' placeholder="' +
			priceText +
			'"' +
			' aria-label="' +
			priceText +
			'"' +
			' class="regular-text">' +
			' <button type="button" class="button lektivo-remove-row">' +
			removeLabel() +
			'</button>';
		container.appendChild( row );
	};

	/**
	 * Appends a specialty row to #lektivo-specialties.
	 */
	window.lektivoAddSpecialtyRow = function () {
		const container = document.getElementById( 'lektivo-specialties' );
		if ( ! container ) {
			return;
		}
		const row = document.createElement( 'div' );
		row.className = 'lektivo-row';
		row.innerHTML =
			'<input type="text"' +
			' name="_lektivo_instructor_specialties[]"' +
			' aria-label="' +
			escapeAttr( specialtyLabel() ) +
			'"' +
			' class="regular-text">' +
			' <button type="button" class="button lektivo-remove-row">' +
			removeLabel() +
			'</button>';
		container.appendChild( row );
	};

	/**
	 * Appends a room row to #lektivo-rooms.
	 */
	window.lektivoAddRoomRow = function () {
		const container = document.getElementById( 'lektivo-rooms' );
		if ( ! container ) {
			return;
		}
		const row = document.createElement( 'div' );
		row.className = 'lektivo-row';
		row.innerHTML =
			'<input type="text"' +
			' name="_lektivo_location_rooms[]"' +
			' aria-label="' +
			escapeAttr( roomLabel() ) +
			'"' +
			' class="regular-text">' +
			' <button type="button" class="button lektivo-remove-row">' +
			removeLabel() +
			'</button>';
		container.appendChild( row );
	};

	document.addEventListener( 'click', function ( event ) {
		const target = event.target;
		if ( ! target || ! target.classList ) {
			return;
		}
		if ( target.classList.contains( 'lektivo-remove-row' ) ) {
			const row = target.closest( '.lektivo-row' );
			if ( row && row.parentElement ) {
				row.parentElement.removeChild( row );
			}
		}
	} );
} )();

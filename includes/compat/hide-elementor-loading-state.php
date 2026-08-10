<?php
/**
 * Hide Elementor editor loading overlays.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( defined( 'DLT_AF_LOADED_HIDE_ELEMENTOR_LOADING' ) ) {
	return;
}
define( 'DLT_AF_LOADED_HIDE_ELEMENTOR_LOADING', true );

/**
 * Return the editor-only CSS used by every injection point.
 *
 * @return string
 */
function dlt_hide_elementor_loading_state_css() {
	return '#elementor-loading,#elementor-loading .elementor-loader-wrapper,#elementor-preview-loading,body.elementor-panel-loading #elementor-panel-state-loading{display:none!important;visibility:hidden!important;opacity:0!important;pointer-events:none!important;}';
}

/**
 * Print the fallback style once in the Elementor editor document.
 */
function dlt_hide_elementor_loading_state_print_style() {
	static $printed = false;

	if ( $printed ) {
		return;
	}

	$printed = true;
	echo "\n<style id=\"hide-elementor-loading-state-editor\">" . esc_html( dlt_hide_elementor_loading_state_css() ) . "</style>\n";
}

/**
 * Check whether the current admin request is the Elementor editor.
 *
 * @return bool
 */
function dlt_hide_elementor_loading_state_is_editor_request() {
	if ( ! is_admin() || empty( $_GET['action'] ) ) {
		return false;
	}

	return 'elementor' === sanitize_key( wp_unslash( $_GET['action'] ) );
}

add_action(
	'elementor/editor/after_enqueue_styles',
	function () {
		wp_add_inline_style( 'elementor-editor', dlt_hide_elementor_loading_state_css() );
	},
	9999
);

add_action(
	'elementor/editor/footer',
	'dlt_hide_elementor_loading_state_print_style',
	99999
);

add_action(
	'elementor/editor/after_enqueue_scripts',
	function () {
		$script = <<<'JS'
(function() {
	'use strict';

	var selectors = [
		'#elementor-loading',
		'#elementor-loading .elementor-loader-wrapper',
		'#elementor-preview-loading',
		'#elementor-panel-state-loading'
	];

	function hide(el) {
		if (el && el.style) {
			el.style.setProperty('display', 'none', 'important');
			el.style.setProperty('visibility', 'hidden', 'important');
			el.style.setProperty('opacity', '0', 'important');
			el.style.setProperty('pointer-events', 'none', 'important');
		}
	}

	function run() {
		selectors.forEach(function(selector) {
			Array.prototype.forEach.call(document.querySelectorAll(selector), hide);
		});
	}

	run();

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', run, { once: true });
	}

	setTimeout(run, 50);
	setTimeout(run, 200);
	setTimeout(run, 500);
	setTimeout(run, 1000);
	setTimeout(run, 2000);
})();
JS;
		wp_add_inline_script( 'elementor-editor', $script, 'after' );
	},
	9999
);

add_action(
	'admin_footer',
	function () {
		if ( dlt_hide_elementor_loading_state_is_editor_request() ) {
			dlt_hide_elementor_loading_state_print_style();
		}
	},
	99999
);

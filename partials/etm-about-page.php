<div id="etm-about" class="wrap">
    <div id="tab_title__wrap">
        <img id="tab_title__logo" />
	    <h1> <?php esc_html_e( 'eTranslation Multilingual About', 'etranslation-multilingual' ); ?></h1>
    </div>	
	<?php do_action( 'etm_settings_navigation_tabs' ); ?>

	<div class="grid feat-header">
		<div class="grid-cell">
			<h2><?php esc_html_e( 'About this plugin', 'etranslation-multilingual' ); ?></h2>
			<p>
				<?php
				echo wp_kses(
					__( 'eTranslation Multilingual is a part of European Multilingual Web (EMW) project by EC (<a href="https://example.com">https://example.com</a>).<br/>User manual for this plugin is available here: <a href="#">[link]</a>', 'etranslation-multilingual' ),
					array(
						'br' => array(),
						'a'  => array( 'href' ),
					)
				);
				?>
			</p>

			<h3><?php esc_html_e( 'More information', 'etranslation-multilingual' ); ?></h3>
			<p class="description">
				<?php echo wp_kses( __( 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.', 'etranslation-multilingual' ), array() ); ?>
			</p>
		</div>
	</div>
</div>

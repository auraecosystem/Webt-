<?php

class ETM_About_Tab {
	/*
	* Add new tab to ETM settings
	*
	* Hooked to etm_settings_tabs
	*/
	public function add_tab_to_navigation( $tabs ) {
		$tabs[] = array(
			'name' => __( 'About', 'etranslation-multilingual' ),
			'url'  => admin_url( 'admin.php?page=etm_about' ),
			'page' => 'etm_about',
		);

		return $tabs;
	}

		/*
	* Add submenu for advanced page tab
	*
	* Hooked to admin_menu
	*/
	public function add_submenu_page() {
		add_submenu_page( 'ETMHidden', 'eTranslation Multilingual About', 'ETMHidden', apply_filters( 'etm_settings_capability', 'manage_options' ), 'etm_about', array( $this, 'about_page_content' ) );
	}

	public function about_page_content() {
		require_once ETM_PLUGIN_DIR . 'partials/etm-about-page.php';
	}

}
